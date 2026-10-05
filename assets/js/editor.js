/**
 * Gridify Plus helpers for the Elementor editor panel.
 */
(function ($) {
  'use strict';

  // Control types that hold no setting of their own.
  var NO_VALUE = {
    section: true,
    tabs: true,
    tab: true,
    button: true,
    heading: true,
    divider: true,
    raw_html: true,
  };

  function clone(value) {
    return value && typeof value === 'object' ? JSON.parse(JSON.stringify(value)) : value;
  }

  /**
   * Change several settings of one element as a single undoable step.
   */
  function applySettings(container, settings) {
    if (!container || !window.$e || !Object.keys(settings).length) return;

    window.$e.run('document/elements/settings', {
      container: container,
      settings: settings,
      options: { external: true },
    });
  }

  /**
   * Restore every control in the clicked button's section to its default.
   */
  function resetSection(controlView) {
    var container = controlView.container || (controlView.options && controlView.options.container);
    var section = controlView.model && controlView.model.get('section');
    if (!container || !section || !container.controls) return;

    var settings = {};
    Object.keys(container.controls).forEach(function (name) {
      var control = container.controls[name];
      if (control.section !== section || NO_VALUE[control.type]) return;
      if (typeof control.default === 'undefined') return;
      settings[name] = clone(control.default);
    });

    applySettings(container, settings);
  }

  /**
   * The element whose settings are open in the panel.
   */
  function currentContainer() {
    var elementor = window.elementor;
    try {
      var page = elementor.getPanelView().getCurrentPageView();
      var view = page && page.getOption && page.getOption('editedElementView');
      if (view && view.getContainer) return view.getContainer();
    } catch (e) {
      // Fall through to the selection API.
    }
    if (elementor.selection && elementor.selection.getElements) {
      return elementor.selection.getElements()[0] || null;
    }
    return null;
  }

  /**
   * Apply a one-click style: several settings at once, defined in PHP.
   */
  function applyPreset(presetId) {
    var presets = (window.gridifyPlusEditorData && window.gridifyPlusEditorData.presets) || {};
    var preset = presets[presetId];
    var container = currentContainer();
    if (!preset || !container || !container.controls) return;

    // Leave out anything this widget has no control for.
    var settings = {};
    Object.keys(preset.settings).forEach(function (name) {
      if (container.controls[name]) settings[name] = clone(preset.settings[name]);
    });

    applySettings(container, settings);
  }

  $(document).on('click', '.gridifyplus-preset', function (event) {
    event.preventDefault();
    applyPreset(this.getAttribute('data-preset'));
  });

  $(window).on('elementor:init', function () {
    window.elementor.channels.editor.on('gridifyplus:editor:reset', resetSection);
  });

  window.gridifyPlusEditor = {
    applySettings: applySettings,
  };
})(jQuery);
