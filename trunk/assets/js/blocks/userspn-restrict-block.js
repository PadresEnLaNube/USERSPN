(function (blocks, element, i18n, components, blockEditor) {
  'use strict';

  var el = element.createElement;
  var Fragment = element.Fragment;
  var __ = i18n.__;
  var InspectorControls = blockEditor.InspectorControls;
  var InnerBlocks = blockEditor.InnerBlocks;
  var useBlockProps = blockEditor.useBlockProps;
  var PanelBody = components.PanelBody;
  var CheckboxControl = components.CheckboxControl;
  var ToggleControl = components.ToggleControl;
  var TextareaControl = components.TextareaControl;

  var roles = (typeof userspnRestrictBlock !== 'undefined' && userspnRestrictBlock.roles) || [];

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

      function toggleRole(slug, checked) {
        var next = checked
          ? selected.concat([slug])
          : selected.filter(function (role) { return role !== slug; });
        props.setAttributes({ roles: next });
      }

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
            roles.map(function (role) {
              return el(CheckboxControl, {
                key: role.slug,
                label: role.label,
                checked: selected.indexOf(role.slug) !== -1,
                onChange: function (checked) { toggleRole(role.slug, checked); },
              });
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
