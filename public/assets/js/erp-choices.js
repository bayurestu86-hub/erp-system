(function (global) {
  'use strict';

  var instances = new WeakMap();

  function getInstance(select) {
    return instances.get(select);
  }

  function setValues(select, values) {
    var instance = getInstance(select);
    if (!instance) { return; }

    instance.removeActiveItems();
    (Array.isArray(values) ? values : [values]).forEach(function (value) {
      if (value !== '' && value !== null && value !== undefined) {
        instance.setChoiceByValue(String(value));
      }
    });
    clearError(select);
  }

  function setChoice(select, value) {
    if (!value) { return; }
    var instance = getInstance(select);
    var exists = Array.prototype.some.call(select.options, function (option) {
      return option.value === value;
    });
    if (!exists && instance) {
      instance.setChoices([{ value: value, label: value }], 'value', 'label', false);
    } else if (!exists) {
      var option = document.createElement('option');
      option.value = value;
      option.textContent = value;
      select.appendChild(option);
    }
  }

  function setDisabled(select, disabled) {
    var instance = getInstance(select);
    select.disabled = disabled;
    if (!instance) { return; }
    if (disabled) {
      instance.disable();
    } else {
      instance.enable();
    }
  }

  function setChoices(select, choices, value) {
    var instance = getInstance(select);
    var selectedValue = value === undefined ? select.value : String(value);
    if (instance) {
      instance.setChoices(choices, 'value', 'label', true);
      if (selectedValue) {
        instance.setChoiceByValue(selectedValue);
      }
      return;
    }

    select.replaceChildren();
    choices.forEach(function (choice) {
      var option = document.createElement('option');
      option.value = choice.value;
      option.textContent = choice.label;
      option.selected = choice.value === selectedValue;
      select.appendChild(option);
    });
  }

  function errorElement(select) {
    var wrapper = select.closest('.choices');
    if (!wrapper) { return null; }
    var feedback = wrapper.parentNode.querySelector('[data-choices-feedback="' + select.id + '"]');
    if (!feedback) {
      feedback = document.createElement('div');
      feedback.className = 'choices-validation-feedback';
      feedback.dataset.choicesFeedback = select.id;
      feedback.id = select.id + '-validation-feedback';
      feedback.setAttribute('aria-live', 'polite');
      wrapper.insertAdjacentElement('afterend', feedback);
    }
    return feedback;
  }

  function showError(select) {
    var wrapper = select.closest('.choices');
    var feedback = errorElement(select);
    if (!wrapper || !feedback) { return; }

    wrapper.classList.add('is-invalid');
    select.setAttribute('aria-invalid', 'true');
    select.setAttribute('aria-describedby', select.id + '-validation-feedback');
    feedback.textContent = select.dataset.requiredMessage || (select.multiple
      ? 'Pilih atau tambahkan setidaknya satu nilai.'
      : 'Pilih atau masukkan nilai.');
    feedback.classList.add('show');
  }

  function clearError(select) {
    var wrapper = select.closest('.choices');
    var feedback = select.id
      ? document.getElementById(select.id + '-validation-feedback')
      : null;
    if (wrapper) { wrapper.classList.remove('is-invalid'); }
    select.removeAttribute('aria-invalid');
    select.removeAttribute('aria-describedby');
    if (feedback) {
      feedback.textContent = '';
      feedback.classList.remove('show');
    }
  }

  function focusSelect(select) {
    var wrapper = select.closest('.choices');
    if (!wrapper) { return; }
    var focusTarget = wrapper.querySelector('.choices__input, .choices__inner');
    if (focusTarget) {
      if (!focusTarget.hasAttribute('tabindex')) { focusTarget.setAttribute('tabindex', '0'); }
      focusTarget.focus();
    }
  }

  function validateForm(form) {
    var invalid = Array.prototype.filter.call(form.querySelectorAll('select[required]'), function (select) {
      if (!select.checkValidity()) {
        showError(select);
        return true;
      }
      clearError(select);
      return false;
    });

    if (invalid.length) {
      focusSelect(invalid[0]);
      return false;
    }
    return true;
  }

  function init(root) {
    root = root || document;
    if (!global.Choices) {
      if (root.querySelector('select:not([data-no-choices])')) {
        console.error('Choices.js is unavailable; select controls were not enhanced.');
      }
      return;
    }

    root.querySelectorAll('select:not([data-no-choices])').forEach(function (select) {
      if (instances.has(select)) { return; }

      var isMultiple = select.multiple;
      var options = {
        allowHTML: select.hasAttribute('data-choices-html'),
        shouldSort: false,
        searchEnabled: true,
        searchFields: ['label', 'value', 'customProperties.searchText'],
        searchResultLimit: 100,
        itemSelectText: '',
        duplicateItemsAllowed: false,
        addChoices: select.hasAttribute('data-choices-add-choices'),
        addItemFilter: function (value) { return !!value && value.trim() !== ''; },
        removeItemButton: isMultiple,
        placeholder: true,
        placeholderValue: select.dataset.placeholder || ''
      };

      var instance = new global.Choices(select, options);
      instances.set(select, instance);
      if (options.allowHTML) {
        var choicesWrapper = select.closest('.choices');
        if (choicesWrapper) {
          choicesWrapper.classList.add('chemical-choice-select');
        }
        var selectedValues = Array.prototype.filter.call(select.options, function (option) {
          return option.selected && option.value !== '';
        }).map(function (option) {
          return option.value;
        });
        instance.removeActiveItems();
        var choices = Array.prototype.map.call(select.options, function (option) {
          return {
            value: option.value,
            label: option.dataset.choicesLabel || option.textContent,
            customProperties: {
              searchText: option.dataset.choicesSearch || option.textContent
            },
            selected: selectedValues.indexOf(option.value) !== -1,
            disabled: option.disabled,
            placeholder: option.value === ''
          };
        });
        instance.setChoices(choices, 'value', 'label', true);
      }

      select.addEventListener('change', function () {
        if (select.checkValidity()) { clearError(select); }
      });
      select.addEventListener('invalid', function (event) {
        event.preventDefault();
        showError(select);
        window.setTimeout(function () {
          var firstInvalid = select.form && select.form.querySelector('select[required]:invalid');
          if (firstInvalid) { focusSelect(firstInvalid); }
        }, 0);
      }, true);

      var form = select.form;
      if (form && !form.dataset.choicesValidationBound) {
        form.dataset.choicesValidationBound = 'true';
        form.addEventListener('submit', function (event) {
          if (!validateForm(form)) {
            event.preventDefault();
            event.stopImmediatePropagation();
          }
        }, true);
        form.addEventListener('reset', function () {
          window.setTimeout(function () {
            form.querySelectorAll('select').forEach(clearError);
          }, 0);
        });
      }
    });
  }

  global.ERPChoices = {
    init: init,
    setValues: setValues,
    setChoice: setChoice,
    setDisabled: setDisabled,
    setChoices: setChoices
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { init(document); });
  } else {
    init(document);
  }
})(window);
