(function (wp) {
  function reactStyle(css) {
    var style = document.createElement('div').style;
    style.cssText = css || '';
    var result = {};
    for (var i = 0; i < style.length; i++) {
      var name = style[i];
      var key = name.indexOf('--') === 0 ? name : name.replace(/-([a-z])/g, function (_, c) { return c.toUpperCase(); });
      result[key] = style.getPropertyValue(name);
    }
    return result;
  }
  wp.hooks.addFilter('editor.BlockListBlock', 'alexandra/native-presentation', function (BlockListBlock) {
    return function (props) {
      var id = props.attributes && props.attributes.acLayout;
      var original = id && window.acNativeEditorLayouts && window.acNativeEditorLayouts[id];
      if (!original) return wp.element.createElement(BlockListBlock, props);
      var wrapper = Object.assign({}, props.wrapperProps || {}, original, { 'data-ac-layout': id });
      if (original.style) wrapper.style = Object.assign({}, reactStyle(original.style), (props.wrapperProps || {}).style);
      return wp.element.createElement(BlockListBlock, Object.assign({}, props, { wrapperProps: wrapper }));
    };
  });
  wp.domReady(function () {
    wp.data.dispatch('core/preferences').set('core', 'showListViewByDefault', true);
    // The editor now shows actual text and image blocks, rather than Elementor fields.
    var editor = wp.data.dispatch('core/editor');
    if (editor && editor.setIsListViewOpened) editor.setIsListViewOpened(true);
  });
})(window.wp);
