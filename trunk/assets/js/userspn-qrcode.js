/**
 * Minimal local QR Code generator for USERSPN (TOTP setup).
 *
 * Byte mode, error-correction level M, versions 1-10. Written for this
 * plugin so the TOTP secret never leaves the browser (previously the
 * otpauth:// URL was sent to Google Charts). No external requests.
 *
 * Exposes window.UserspnQRCode.toSvg(text) -> SVG string, or null when
 * the text does not fit (caller should fall back to the manual secret).
 */
(function (global) {
  'use strict';

  // ECC level M tables for versions 1..10 (index 0 unused).
  var ECC_PER_BLOCK = [0, 10, 16, 26, 18, 24, 16, 18, 22, 22, 26];
  var NUM_BLOCKS = [0, 1, 1, 1, 2, 2, 4, 4, 4, 5, 5];
  var TOTAL_CODEWORDS = [0, 26, 44, 70, 100, 134, 172, 196, 242, 292, 346];
  var ALIGNMENT_CENTERS = [
    [], [], [6, 18], [6, 22], [6, 26], [6, 30],
    [6, 34], [6, 22, 38], [6, 24, 42], [6, 26, 46], [6, 28, 50]
  ];

  // Galois field tables (primitive polynomial 0x11d).
  var GF_EXP = new Array(512);
  var GF_LOG = new Array(256);
  (function () {
    var x = 1;
    for (var i = 0; i < 255; i++) {
      GF_EXP[i] = x;
      GF_LOG[x] = i;
      x <<= 1;
      if (x & 0x100) x ^= 0x11d;
    }
    for (var j = 255; j < 512; j++) GF_EXP[j] = GF_EXP[j - 255];
  })();

  function gfMul(a, b) {
    return (a === 0 || b === 0) ? 0 : GF_EXP[GF_LOG[a] + GF_LOG[b]];
  }

  function reedSolomonDivisor(degree) {
    var result = [];
    for (var i = 0; i < degree - 1; i++) result.push(0);
    result.push(1);
    var root = 1;
    for (var j = 0; j < degree; j++) {
      for (var k = 0; k < result.length; k++) {
        result[k] = gfMul(result[k], root);
        if (k + 1 < result.length) result[k] ^= result[k + 1];
      }
      root = gfMul(root, 0x02);
    }
    return result;
  }

  function reedSolomonRemainder(data, divisor) {
    var result = divisor.map(function () { return 0; });
    data.forEach(function (b) {
      var factor = b ^ result.shift();
      result.push(0);
      divisor.forEach(function (coef, i) {
        result[i] ^= gfMul(coef, factor);
      });
    });
    return result;
  }

  function utf8Bytes(text) {
    if (typeof TextEncoder !== 'undefined') {
      return Array.prototype.slice.call(new TextEncoder().encode(text));
    }
    var encoded = unescape(encodeURIComponent(text));
    var bytes = [];
    for (var i = 0; i < encoded.length; i++) bytes.push(encoded.charCodeAt(i));
    return bytes;
  }

  function dataCodewords(version) {
    return TOTAL_CODEWORDS[version] - ECC_PER_BLOCK[version] * NUM_BLOCKS[version];
  }

  function encodeDataCodewords(bytes, version) {
    var capacityBits = dataCodewords(version) * 8;
    var bits = [];
    function append(value, length) {
      for (var i = length - 1; i >= 0; i--) bits.push((value >>> i) & 1);
    }
    append(0x4, 4); // byte mode
    append(bytes.length, version <= 9 ? 8 : 16);
    bytes.forEach(function (b) { append(b, 8); });
    // Terminator and byte alignment.
    append(0, Math.min(4, capacityBits - bits.length));
    append(0, (8 - bits.length % 8) % 8);
    // Pad bytes.
    for (var pad = 0xec; bits.length < capacityBits; pad ^= 0xec ^ 0x11) {
      append(pad, 8);
    }
    var codewords = [];
    for (var i = 0; i < bits.length; i += 8) {
      var byte = 0;
      for (var j = 0; j < 8; j++) byte = (byte << 1) | bits[i + j];
      codewords.push(byte);
    }
    return codewords;
  }

  function addEccAndInterleave(data, version) {
    var numBlocks = NUM_BLOCKS[version];
    var eccLen = ECC_PER_BLOCK[version];
    var rawCodewords = TOTAL_CODEWORDS[version];
    var numShortBlocks = numBlocks - (rawCodewords % numBlocks);
    var shortBlockLen = Math.floor(rawCodewords / numBlocks);
    var divisor = reedSolomonDivisor(eccLen);
    var blocks = [];
    var k = 0;
    for (var i = 0; i < numBlocks; i++) {
      var datLen = shortBlockLen - eccLen + (i >= numShortBlocks ? 1 : 0);
      var block = data.slice(k, k + datLen);
      k += datLen;
      var ecc = reedSolomonRemainder(block, divisor);
      if (i < numShortBlocks) block.push(0); // placeholder, skipped below
      blocks.push(block.concat(ecc));
    }
    var result = [];
    var maxLen = Math.max.apply(null, blocks.map(function (b) { return b.length; }));
    for (var j = 0; j < maxLen; j++) {
      blocks.forEach(function (block, idx) {
        // Skip the placeholder pad byte in short blocks.
        if (j === shortBlockLen - eccLen && idx < numShortBlocks) return;
        if (j < block.length) result.push(block[j]);
      });
    }
    return result;
  }

  function makeMatrix(version) {
    var size = version * 4 + 17;
    var modules = [];
    var isFunction = [];
    for (var y = 0; y < size; y++) {
      modules.push(new Array(size).fill(false));
      isFunction.push(new Array(size).fill(false));
    }
    function setFunction(x, y, dark) {
      if (x >= 0 && x < size && y >= 0 && y < size) {
        modules[y][x] = dark;
        isFunction[y][x] = true;
      }
    }
    // Timing patterns.
    for (var i = 0; i < size; i++) {
      setFunction(6, i, i % 2 === 0);
      setFunction(i, 6, i % 2 === 0);
    }
    // Finder patterns with separators.
    function finder(cx, cy) {
      for (var dy = -4; dy <= 4; dy++) {
        for (var dx = -4; dx <= 4; dx++) {
          var dist = Math.max(Math.abs(dx), Math.abs(dy));
          setFunction(cx + dx, cy + dy, dist !== 2 && dist !== 4);
        }
      }
    }
    finder(3, 3);
    finder(size - 4, 3);
    finder(3, size - 4);
    // Alignment patterns.
    var centers = ALIGNMENT_CENTERS[version];
    centers.forEach(function (cy) {
      centers.forEach(function (cx) {
        // Skip positions overlapping the finder patterns.
        if ((cx === centers[0] && cy === centers[0]) ||
            (cx === centers[0] && cy === centers[centers.length - 1]) ||
            (cx === centers[centers.length - 1] && cy === centers[0])) {
          return;
        }
        for (var dy = -2; dy <= 2; dy++) {
          for (var dx = -2; dx <= 2; dx++) {
            setFunction(cx + dx, cy + dy, Math.max(Math.abs(dx), Math.abs(dy)) !== 1);
          }
        }
      });
    });
    // Reserve format information areas (filled after mask choice).
    for (var j = 0; j <= 5; j++) setFunction(8, j, false);
    setFunction(8, 7, false);
    setFunction(8, 8, false);
    setFunction(7, 8, false);
    for (var m = 9; m < 15; m++) setFunction(14 - m, 8, false);
    for (var n = 0; n < 8; n++) setFunction(size - 1 - n, 8, false);
    for (var p = 8; p < 15; p++) setFunction(8, size - 15 + p, false);
    setFunction(8, size - 8, true); // dark module
    // Version information for versions >= 7.
    if (version >= 7) {
      var rem = version;
      for (var q = 0; q < 12; q++) {
        rem = (rem << 1) ^ ((rem >>> 11) * 0x1f25);
      }
      var versionBits = (version << 12) | (rem & 0xfff);
      for (var r = 0; r < 18; r++) {
        var bit = ((versionBits >>> r) & 1) !== 0;
        setFunction(size - 11 + (r % 3), Math.floor(r / 3), bit);
        setFunction(Math.floor(r / 3), size - 11 + (r % 3), bit);
      }
    }
    return { size: size, modules: modules, isFunction: isFunction };
  }

  function drawCodewords(matrix, data) {
    var size = matrix.size;
    var bits = [];
    data.forEach(function (byte) {
      for (var i = 7; i >= 0; i--) bits.push((byte >>> i) & 1);
    });
    var bitIndex = 0;
    // Zigzag upward in 2-column strips, skipping column 6.
    for (var right = size - 1; right >= 1; right -= 2) {
      if (right === 6) right = 5;
      for (var vert = 0; vert < size; vert++) {
        for (var j = 0; j < 2; j++) {
          var x = right - j;
          var upward = ((right + 1) & 2) === 0;
          var y = upward ? size - 1 - vert : vert;
          if (!matrix.isFunction[y][x]) {
            matrix.modules[y][x] = bitIndex < bits.length ? bits[bitIndex] === 1 : false;
            bitIndex++;
          }
        }
      }
    }
  }

  function maskBit(mask, x, y) {
    switch (mask) {
      case 0: return (x + y) % 2 === 0;
      case 1: return y % 2 === 0;
      case 2: return x % 3 === 0;
      case 3: return (x + y) % 3 === 0;
      case 4: return (Math.floor(y / 2) + Math.floor(x / 3)) % 2 === 0;
      case 5: return (x * y) % 2 + (x * y) % 3 === 0;
      case 6: return ((x * y) % 2 + (x * y) % 3) % 2 === 0;
      case 7: return ((x + y) % 2 + (x * y) % 3) % 2 === 0;
      default: return false;
    }
  }

  function applyMask(matrix, mask) {
    for (var y = 0; y < matrix.size; y++) {
      for (var x = 0; x < matrix.size; x++) {
        if (!matrix.isFunction[y][x] && maskBit(mask, x, y)) {
          matrix.modules[y][x] = !matrix.modules[y][x];
        }
      }
    }
  }

  function drawFormatBits(matrix, mask) {
    var size = matrix.size;
    var data = mask; // ECC level M format indicator bits are 00.
    var rem = data;
    for (var i = 0; i < 10; i++) {
      rem = (rem << 1) ^ ((rem >>> 9) * 0x537);
    }
    var bits = ((data << 10) | (rem & 0x3ff)) ^ 0x5412;
    function bit(n) { return ((bits >>> n) & 1) !== 0; }
    for (var j = 0; j <= 5; j++) matrix.modules[j][8] = bit(j);
    matrix.modules[7][8] = bit(6);
    matrix.modules[8][8] = bit(7);
    matrix.modules[8][7] = bit(8);
    for (var k = 9; k < 15; k++) matrix.modules[8][14 - k] = bit(k);
    for (var m = 0; m < 8; m++) matrix.modules[8][size - 1 - m] = bit(m);
    for (var n = 8; n < 15; n++) matrix.modules[size - 15 + n][8] = bit(n);
    matrix.modules[size - 8][8] = true; // dark module
  }

  function penaltyScore(matrix) {
    var size = matrix.size;
    var modules = matrix.modules;
    var score = 0;
    // Adjacent modules in row/column with same color (runs of >= 5).
    function runPenalty(line) {
      var result = 0;
      var runColor = line[0];
      var runLen = 1;
      for (var i = 1; i < line.length; i++) {
        if (line[i] === runColor) {
          runLen++;
        } else {
          if (runLen >= 5) result += 3 + (runLen - 5);
          runColor = line[i];
          runLen = 1;
        }
      }
      if (runLen >= 5) result += 3 + (runLen - 5);
      return result;
    }
    var x, y;
    for (y = 0; y < size; y++) score += runPenalty(modules[y]);
    for (x = 0; x < size; x++) {
      var column = [];
      for (y = 0; y < size; y++) column.push(modules[y][x]);
      score += runPenalty(column);
    }
    // 2x2 blocks of the same color.
    for (y = 0; y < size - 1; y++) {
      for (x = 0; x < size - 1; x++) {
        if (modules[y][x] === modules[y][x + 1] &&
            modules[y][x] === modules[y + 1][x] &&
            modules[y][x] === modules[y + 1][x + 1]) {
          score += 3;
        }
      }
    }
    // Balance of dark modules.
    var dark = 0;
    modules.forEach(function (row) {
      row.forEach(function (cell) { if (cell) dark++; });
    });
    var total = size * size;
    var percent = dark * 100 / total;
    score += Math.floor(Math.abs(percent - 50) / 5) * 10;
    return score;
  }

  /**
   * Build the QR module matrix for the given text.
   * Returns {size, modules} or null if the text is too long.
   */
  function encode(text) {
    var bytes = utf8Bytes(text);
    var version = 0;
    for (var v = 1; v <= 10; v++) {
      var headerBits = 4 + (v <= 9 ? 8 : 16);
      if (headerBits + bytes.length * 8 <= dataCodewords(v) * 8) {
        version = v;
        break;
      }
    }
    if (version === 0) return null;
    var data = encodeDataCodewords(bytes, version);
    var codewords = addEccAndInterleave(data, version);
    var best = null;
    var bestScore = Infinity;
    for (var mask = 0; mask < 8; mask++) {
      var matrix = makeMatrix(version);
      drawCodewords(matrix, codewords);
      applyMask(matrix, mask);
      drawFormatBits(matrix, mask);
      var score = penaltyScore(matrix);
      if (score < bestScore) {
        bestScore = score;
        best = matrix;
      }
    }
    return { size: best.size, modules: best.modules, version: version };
  }

  function toSvg(text, cellSize) {
    var qr = encode(text);
    if (!qr) return null;
    var cell = cellSize || 5;
    var margin = 4;
    var dimension = (qr.size + margin * 2) * cell;
    var path = '';
    for (var y = 0; y < qr.size; y++) {
      for (var x = 0; x < qr.size; x++) {
        if (qr.modules[y][x]) {
          path += 'M' + (x + margin) * cell + ' ' + (y + margin) * cell +
                  'h' + cell + 'v' + cell + 'h' + (-cell) + 'z';
        }
      }
    }
    return '<svg xmlns="http://www.w3.org/2000/svg" width="' + dimension +
      '" height="' + dimension + '" viewBox="0 0 ' + dimension + ' ' + dimension +
      '" role="img" aria-label="QR Code"><rect width="100%" height="100%" fill="#ffffff"/>' +
      '<path d="' + path + '" fill="#000000"/></svg>';
  }

  var api = { encode: encode, toSvg: toSvg };
  global.UserspnQRCode = api;
  if (typeof module !== 'undefined' && module.exports) {
    module.exports = api;
  }
})(typeof window !== 'undefined' ? window : this);
