(function (blocks, element, i18n, components, blockEditor) {
  'use strict';

  var el = element.createElement;
  var Fragment = element.Fragment;
  var __ = i18n.__;
  var sprintf = i18n.sprintf || function (format, value) {
    return String(format).replace('%s', value);
  };
  var InspectorControls = blockEditor.InspectorControls;
  var InnerBlocks = blockEditor.InnerBlocks;
  var useBlockProps = blockEditor.useBlockProps;
  var PanelBody = components.PanelBody;
  var BaseControl = components.BaseControl;
  var ToggleControl = components.ToggleControl;
  var TextareaControl = components.TextareaControl;

  var roles = (typeof userspnRestrictBlock !== 'undefined' && userspnRestrictBlock.roles) || [];

  function normalizeText(value) {
    var text = String(value || '').toLowerCase();
    // Accent-insensitive search (e.g. "edicion" matches "Edición").
    if (text.normalize) {
      text = text.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    }
    return text;
  }

  /**
   * Searchable multi-select for roles, using the plugin selector markup
   * (userspn-selector classes) as a React component: the jQuery selector
   * rewrites the DOM outside React, so it cannot live in the inspector.
   * Value is the same array of role slugs the checkboxes used to write.
   */
  function RoleMultiSelect(props) {
    var openState = element.useState(false);
    var open = openState[0];
    var setOpen = openState[1];
    var queryState = element.useState('');
    var query = queryState[0];
    var setQuery = queryState[1];
    var rootRef = element.useRef(null);
    var toggleRef = element.useRef(null);
    var searchRef = element.useRef(null);
    var reactId = element.useId ? element.useId() : '';
    var listId = 'userspn-restrict-roles-' + String(reactId).replace(/[^a-zA-Z0-9_-]/g, '');

    var selected = (props.selected || []).filter(function (slug, index, list) {
      return typeof slug === 'string' && slug !== '' && list.indexOf(slug) === index;
    });

    element.useEffect(function () {
      if (!open) {
        return undefined;
      }
      if (searchRef.current) {
        searchRef.current.focus();
      }
      function onDocumentMouseDown(event) {
        if (rootRef.current && !rootRef.current.contains(event.target)) {
          setOpen(false);
        }
      }
      document.addEventListener('mousedown', onDocumentMouseDown);
      return function () {
        document.removeEventListener('mousedown', onDocumentMouseDown);
      };
    }, [open]);

    function labelFor(slug) {
      for (var i = 0; i < props.roles.length; i++) {
        if (props.roles[i].slug === slug) {
          return props.roles[i].label;
        }
      }
      // Role deleted/renamed after the block was saved: keep the slug
      // visible (and removable) instead of silently dropping it.
      return slug;
    }

    function toggleRole(slug) {
      var next = selected.indexOf(slug) !== -1
        ? selected.filter(function (role) { return role !== slug; })
        : selected.concat([slug]);
      props.onChange(next);
    }

    function closeAndRefocus() {
      setOpen(false);
      if (toggleRef.current) {
        toggleRef.current.focus();
      }
    }

    var needle = normalizeText(query.trim());
    var filtered = props.roles.filter(function (role) {
      return needle === ''
        || normalizeText(role.label).indexOf(needle) !== -1
        || normalizeText(role.slug).indexOf(needle) !== -1;
    });

    var controlChildren = selected.map(function (slug) {
      var label = labelFor(slug);
      return el(
        'span',
        { key: slug, className: 'userspn-selector__multi-value' },
        el('span', { className: 'userspn-selector__multi-value__label' }, label),
        el(
          'button',
          {
            type: 'button',
            className: 'userspn-selector__multi-value__remove userspn-restrict-role-select__remove',
            /* translators: %s: role name. */
            'aria-label': sprintf(__('Remove %s', 'userspn'), label),
            onClick: function (event) {
              event.stopPropagation();
              toggleRole(slug);
            },
          },
          '×'
        )
      );
    });

    if (selected.length === 0) {
      controlChildren.push(el(
        'span',
        { key: 'placeholder', className: 'userspn-selector__placeholder' },
        __('Select roles…', 'userspn')
      ));
    }

    controlChildren.push(el(
      'button',
      {
        key: 'toggle',
        ref: toggleRef,
        type: 'button',
        className: 'userspn-selector__indicator userspn-restrict-role-select__toggle',
        'aria-haspopup': 'listbox',
        'aria-expanded': open,
        'aria-controls': listId,
        'aria-label': __('Allowed roles', 'userspn'),
        onClick: function (event) {
          event.stopPropagation();
          setOpen(!open);
        },
      },
      el('span', { className: 'userspn-restrict-role-select__caret', 'aria-hidden': 'true' })
    ));

    var menu = null;
    if (open) {
      var optionChildren = [];
      if (props.roles.length === 0) {
        optionChildren.push(el(
          'div',
          { key: 'empty', className: 'userspn-restrict-role-select__empty' },
          __('No roles available.', 'userspn')
        ));
      } else if (filtered.length === 0) {
        optionChildren.push(el(
          'div',
          { key: 'no-match', className: 'userspn-restrict-role-select__empty' },
          __('No roles match your search.', 'userspn')
        ));
      } else {
        filtered.forEach(function (role) {
          var isSelected = selected.indexOf(role.slug) !== -1;
          optionChildren.push(el(
            'button',
            {
              key: role.slug,
              type: 'button',
              role: 'option',
              'aria-selected': isSelected,
              className: 'userspn-selector__option userspn-restrict-role-select__option'
                + (isSelected ? ' userspn-selector__option--is-selected' : ''),
              onClick: function () { toggleRole(role.slug); },
            },
            el(
              'span',
              { className: 'userspn-restrict-role-select__check', 'aria-hidden': 'true' },
              isSelected ? '✓' : ''
            ),
            role.label
          ));
        });
      }

      menu = el(
        'div',
        { className: 'userspn-selector__menu userspn-restrict-role-select__menu' },
        el(
          'div',
          { className: 'userspn-selector__search' },
          el('input', {
            ref: searchRef,
            type: 'search',
            value: query,
            placeholder: __('Search roles…', 'userspn'),
            'aria-label': __('Search roles…', 'userspn'),
            onChange: function (event) { setQuery(event.target.value); },
            onKeyDown: function (event) {
              if (event.key === 'Escape') {
                event.preventDefault();
                closeAndRefocus();
              }
            },
          })
        ),
        el(
          'div',
          {
            id: listId,
            role: 'listbox',
            'aria-multiselectable': 'true',
            'aria-label': __('Allowed roles', 'userspn'),
            className: 'userspn-selector__options userspn-restrict-role-select__options',
          },
          optionChildren
        ),
        selected.length > 0
          ? el(
              'div',
              { className: 'userspn-restrict-role-select__footer' },
              el(
                'button',
                {
                  type: 'button',
                  className: 'userspn-restrict-role-select__clear',
                  onClick: function () { props.onChange([]); },
                },
                __('Clear all', 'userspn')
              )
            )
          : null
      );
    }

    var selector = el(
      'div',
      {
        ref: rootRef,
        className: 'userspn-selector userspn-restrict-role-select',
        onKeyDown: function (event) {
          if (event.key === 'Escape' && open) {
            event.preventDefault();
            closeAndRefocus();
          }
        },
      },
      el(
        'div',
        {
          className: 'userspn-selector__control userspn-restrict-role-select__control'
            + (open ? ' userspn-selector__control--is-open' : ''),
          onClick: function () { setOpen(!open); },
        },
        el(
          'div',
          { className: 'userspn-selector__value-container' },
          controlChildren
        )
      ),
      menu
    );

    if (BaseControl) {
      return el(
        BaseControl,
        {
          label: __('Allowed roles', 'userspn'),
          help: __('Search and select one or more roles. Leave it empty to allow any logged-in user.', 'userspn'),
        },
        selector
      );
    }
    return selector;
  }

  blocks.registerBlockType('userspn/restrict', {
    apiVersion: 3,
    title: __('Restricted content', 'userspn'),
    description: __('Only show the inner blocks to logged-in users or to selected roles. Everyone else sees the members-only message.', 'userspn'),
    icon: 'lock',
    category: 'widgets',
    attributes: {
      roles: { type: 'array', items: { type: 'string' }, default: [] },
      loggedInOnly: { type: 'boolean', default: false },
      message: { type: 'string', default: '' },
    },
    supports: { html: false },
    edit: function (props) {
      var attributes = props.attributes;
      var selected = attributes.roles || [];

      var summary = attributes.loggedInOnly || selected.length === 0
        ? __('Visible to any logged-in user (administrators always).', 'userspn')
        : __('Visible to the selected roles (administrators always).', 'userspn');

      return el(
        Fragment,
        {},
        el(
          InspectorControls,
          {},
          el(
            PanelBody,
            { title: __('Content access', 'userspn'), initialOpen: true },
            el(ToggleControl, {
              label: __('Any logged-in user', 'userspn'),
              checked: !!attributes.loggedInOnly,
              onChange: function (value) { props.setAttributes({ loggedInOnly: value }); },
              help: __('When no role is selected, the content is also limited to logged-in users.', 'userspn'),
            }),
            el(RoleMultiSelect, {
              roles: roles,
              selected: selected,
              onChange: function (next) { props.setAttributes({ roles: next }); },
            }),
            el(TextareaControl, {
              label: __('Custom message (optional)', 'userspn'),
              value: attributes.message || '',
              onChange: function (value) { props.setAttributes({ message: value }); },
              help: __('Shown instead of the content. Leave empty to use the site-wide message from UsersPN > Access & approvals.', 'userspn'),
            })
          )
        ),
        el(
          'div',
          useBlockProps({ className: 'userspn-restrict-block' }),
          el(
            'div',
            {
              style: {
                border: '1px dashed #8c8f94',
                borderRadius: '6px',
                padding: '12px 16px',
              },
            },
            el(
              'p',
              { style: { margin: '0 0 8px', fontSize: '12px', textTransform: 'uppercase', letterSpacing: '.04em', color: '#646970' } },
              __('Restricted content — ', 'userspn') + summary
            ),
            el(InnerBlocks, {})
          )
        )
      );
    },
    save: function () {
      // Inner blocks are stored in the post; the PHP render callback only
      // outputs them for visitors with access.
      return el(InnerBlocks.Content, {});
    },
  });
})(
  window.wp.blocks,
  window.wp.element,
  window.wp.i18n,
  window.wp.components,
  window.wp.blockEditor || window.wp.editor
);
