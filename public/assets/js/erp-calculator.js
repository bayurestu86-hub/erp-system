(function (global, document) {
  'use strict';

  var activeInput = null;
  var display = null;
  var expression = null;
  var modalElement = null;
  var modal = null;
  var parentModalElement = null;
  var parentModal = null;
  var state = {
    accumulator: null,
    operator: null,
    waitingForOperand: false
  };

  function parseValue(value, input) {
    var normalized = String(value || '').trim().replace(/\s/g, '');
    if (!normalized) { return null; }

    var localeFormat = input && input.dataset.calculatorLocaleFormat === 'true';
    var hasComma = normalized.indexOf(',') !== -1;
    var hasDot = normalized.indexOf('.') !== -1;

    if (localeFormat) {
      if (hasComma && hasDot) {
        normalized = normalized.replace(/\./g, '').replace(',', '.');
      } else if (hasComma) {
        normalized = normalized.replace(',', '.');
      } else if (/^-?\d{1,3}(?:\.\d{3})+$/.test(normalized)) {
        normalized = normalized.replace(/\./g, '');
      }
    } else if (hasComma && hasDot) {
      if (normalized.lastIndexOf(',') > normalized.lastIndexOf('.')) {
        normalized = normalized.replace(/\./g, '').replace(',', '.');
      } else {
        normalized = normalized.replace(/,/g, '');
      }
    } else if (hasComma) {
      normalized = normalized.replace(',', '.');
    }

    var number = Number(normalized);
    return Number.isFinite(number) ? number : null;
  }

  function getInputPrecision(input) {
    var precision = input ? Number(input.dataset.calculatorPrecision) : NaN;
    return Number.isInteger(precision) && precision >= 0 && precision <= 6 ? precision : 2;
  }

  function formatNumber(value, precision) {
    if (!Number.isInteger(precision)) { precision = 2; }
    return new Intl.NumberFormat('id-ID', {
      minimumFractionDigits: 0,
      maximumFractionDigits: precision
    }).format(value);
  }

  function formatInputValue(input, value) {
    var precision = getInputPrecision(input);
    if (input.dataset.calculatorLocaleFormat === 'true') {
      return formatNumber(value, precision);
    }
    return input.dataset.calculatorTrimTrailingZeros === 'true'
      ? formatDecimal(value, precision)
      : value.toFixed(precision);
  }

  function validateRange(input, value, report) {
    var minRaw = input.dataset.minValue || input.getAttribute('min');
    var maxRaw = input.dataset.maxValue || input.getAttribute('max');
    var min = minRaw !== null && minRaw !== '' ? Number(String(minRaw).replace(',', '.')) : NaN;
    var max = maxRaw !== null && maxRaw !== '' ? Number(String(maxRaw).replace(',', '.')) : NaN;
    var message = '';

    if (Number.isFinite(min) && value < min) {
      message = 'Jumlah minimal adalah ' + formatNumber(min, getInputPrecision(input)) + '.';
    } else if (Number.isFinite(max) && value > max) {
      message = 'Jumlah maksimal adalah ' + formatNumber(max, getInputPrecision(input)) + '.';
    }

    input.setCustomValidity(message);
    var errorNode = modalElement ? modalElement.querySelector('.erp-calculator-error') : null;
    if (errorNode && modalElement.classList.contains('show')) {
      errorNode.textContent = message;
      errorNode.classList.toggle('d-none', message === '');
    }
    if (message && report && (!modalElement || !modalElement.classList.contains('show'))) {
      input.reportValidity();
    }
    return message === '';
  }

  function formatInput(input) {
    var value = parseValue(input.value, input);
    if (value !== null) {
      input.value = formatInputValue(input, value);
      validateRange(input, value, false);
    } else if (input.value.trim() !== '') {
      input.setCustomValidity('Masukkan angka yang valid.');
    } else {
      input.setCustomValidity('');
    }
  }

  function formatDecimal(value, precision) {
    return value.toFixed(precision).replace(/(\.\d*?[1-9])0+$|\.0+$/, '$1');
  }

  function updateDisplay() {
    var value = Number(state.display || 0);
    display.textContent = Number.isFinite(value) ? formatNumber(value) : '0';
    expression.textContent = state.operator
      ? formatNumber(state.accumulator) + ' ' + state.operator
      : '';
  }

  function calculate(left, right, operator) {
    if (operator === '+') { return left + right; }
    if (operator === '-') { return left - right; }
    if (operator === '×') { return left * right; }
    if (operator === '÷') { return right === 0 ? left : left / right; }
    return right;
  }

  function pressDigit(digit) {
    if (state.waitingForOperand) {
      state.display = digit === '.' ? '0.' : digit;
      state.waitingForOperand = false;
    } else if (digit === '.' && state.display.indexOf('.') !== -1) {
      return;
    } else {
      state.display = digit === '.' && !state.display ? '0.' : state.display + digit;
    }
    updateDisplay();
  }

  function pressOperator(operator) {
    var current = Number(state.display || 0);
    if (state.accumulator !== null && state.operator && !state.waitingForOperand) {
      current = calculate(state.accumulator, current, state.operator);
      state.display = String(current);
    }
    state.accumulator = current;
    state.operator = operator;
    state.waitingForOperand = true;
    updateDisplay();
  }

  function pressEquals() {
    if (state.accumulator === null || !state.operator) { return; }
    state.display = String(calculate(
      state.accumulator,
      Number(state.display || 0),
      state.operator
    ));
    state.accumulator = null;
    state.operator = null;
    state.waitingForOperand = true;
    updateDisplay();
  }

  function applyValue() {
    if (!activeInput) { return; }
    pressEquals();
    var value = Number(state.display || 0);
    if (!validateRange(activeInput, value, true)) { return; }
    activeInput.value = formatInputValue(activeInput, value);
    activeInput.dispatchEvent(new Event('input', { bubbles: true }));
    activeInput.dispatchEvent(new Event('change', { bubbles: true }));
    modal.hide();
  }

  function open(input) {
    if (!input || !input.matches('[data-calculator]')) { return; }
    if (!global.bootstrap || !global.bootstrap.Modal) {
      console.error('Bootstrap Modal is unavailable; calculator was not opened.');
      return;
    }

    activeInput = input;
    var initialValue = parseValue(input.value, input);
    state.display = initialValue === null ? '0' : String(initialValue);
    state.accumulator = null;
    state.operator = null;
    state.waitingForOperand = false;
    updateDisplay();
    var errorNode = modalElement ? modalElement.querySelector('.erp-calculator-error') : null;
    if (errorNode) {
      errorNode.textContent = '';
      errorNode.classList.add('d-none');
    }
    parentModalElement = input.closest('.modal.show');
    if (parentModalElement && parentModalElement !== modalElement) {
      parentModal = global.bootstrap.Modal.getOrCreateInstance(parentModalElement);
      parentModalElement.addEventListener('hidden.bs.modal', function () {
        modal.show();
      }, { once: true });
      parentModal.hide();
    } else {
      parentModalElement = null;
      parentModal = null;
      modal.show();
    }
  }

  function createModal() {
    modalElement = document.createElement('div');
    modalElement.className = 'modal fade';
    modalElement.id = 'erpCalculatorModal';
    modalElement.tabIndex = -1;
    modalElement.setAttribute('aria-labelledby', 'erpCalculatorTitle');
    modalElement.setAttribute('aria-hidden', 'true');
    modalElement.innerHTML =
      '<div class="modal-dialog modal-dialog-centered erp-calculator-dialog">' +
        '<div class="modal-content">' +
          '<div class="modal-header">' +
            '<h5 class="modal-title" id="erpCalculatorTitle">Kalkulator</h5>' +
            '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>' +
          '</div>' +
          '<div class="modal-body">' +
            '<div class="erp-calculator-display mb-3" aria-live="polite">' +
              '<div class="erp-calculator-expression"></div>' +
              '<output class="erp-calculator-value">0,00</output>' +
            '</div>' +
            '<div class="erp-calculator-error alert alert-danger py-2 mb-3 d-none" role="alert"></div>' +
            '<div class="erp-calculator-keys">' +
              '<button type="button" class="btn btn-falcon-default" data-calc-action="clear">C</button>' +
              '<button type="button" class="btn btn-falcon-default" data-calc-action="sign">±</button>' +
              '<button type="button" class="btn btn-falcon-default" data-calc-action="backspace">⌫</button>' +
              '<button type="button" class="btn btn-falcon-primary" data-calc-operator="÷">÷</button>' +
              '<button type="button" class="btn btn-falcon-default" data-calc-digit="7">7</button>' +
              '<button type="button" class="btn btn-falcon-default" data-calc-digit="8">8</button>' +
              '<button type="button" class="btn btn-falcon-default" data-calc-digit="9">9</button>' +
              '<button type="button" class="btn btn-falcon-primary" data-calc-operator="×">×</button>' +
              '<button type="button" class="btn btn-falcon-default" data-calc-digit="4">4</button>' +
              '<button type="button" class="btn btn-falcon-default" data-calc-digit="5">5</button>' +
              '<button type="button" class="btn btn-falcon-default" data-calc-digit="6">6</button>' +
              '<button type="button" class="btn btn-falcon-primary" data-calc-operator="-">−</button>' +
              '<button type="button" class="btn btn-falcon-default" data-calc-digit="1">1</button>' +
              '<button type="button" class="btn btn-falcon-default" data-calc-digit="2">2</button>' +
              '<button type="button" class="btn btn-falcon-default" data-calc-digit="3">3</button>' +
              '<button type="button" class="btn btn-falcon-primary" data-calc-operator="+">+</button>' +
              '<button type="button" class="btn btn-falcon-default" data-calc-digit="0">0</button>' +
              '<button type="button" class="btn btn-falcon-default" data-calc-digit=".">,</button>' +
              '<button type="button" class="btn btn-falcon-primary" data-calc-action="equals">=</button>' +
              '<button type="button" class="btn btn-primary" data-calc-action="apply">Pakai</button>' +
            '</div>' +
          '</div>' +
        '</div>' +
      '</div>';
    document.body.appendChild(modalElement);
    display = modalElement.querySelector('.erp-calculator-value');
    expression = modalElement.querySelector('.erp-calculator-expression');
    modal = global.bootstrap.Modal.getOrCreateInstance(modalElement);

    modalElement.addEventListener('click', function (event) {
      var button = event.target.closest('button');
      if (!button) { return; }
      if (button.hasAttribute('data-calc-digit')) {
        pressDigit(button.getAttribute('data-calc-digit'));
      } else if (button.hasAttribute('data-calc-operator')) {
        pressOperator(button.getAttribute('data-calc-operator'));
      } else {
        var action = button.getAttribute('data-calc-action');
        if (action === 'clear') {
          state.display = '0';
          state.accumulator = null;
          state.operator = null;
          state.waitingForOperand = false;
          updateDisplay();
        } else if (action === 'sign') {
          state.display = String(Number(state.display || 0) * -1);
          updateDisplay();
        } else if (action === 'backspace') {
          state.display = state.waitingForOperand ? '0' : state.display.slice(0, -1) || '0';
          updateDisplay();
        } else if (action === 'equals') {
          pressEquals();
        } else if (action === 'apply') {
          applyValue();
        }
      }
    });

    modalElement.addEventListener('keydown', function (event) {
      if (event.ctrlKey || event.metaKey || event.altKey) { return; }

      var key = event.key;
      var numpadDigit = String(event.code || '').match(/^Numpad([0-9])$/);
      if (numpadDigit) {
        key = numpadDigit[1];
      } else if (event.code === 'NumpadDecimal') {
        key = '.';
      } else if (event.code === 'NumpadAdd') {
        key = '+';
      } else if (event.code === 'NumpadSubtract') {
        key = '-';
      } else if (event.code === 'NumpadMultiply') {
        key = '*';
      } else if (event.code === 'NumpadDivide') {
        key = '/';
      }

      if (/^[0-9]$/.test(key)) {
        pressDigit(key);
      } else if (key === '.' || key === ',') {
        pressDigit('.');
      } else if (key === '+' || key === '-') {
        pressOperator(key);
      } else if (key === '*' || key === 'x' || key === 'X') {
        pressOperator('×');
      } else if (key === '/') {
        pressOperator('÷');
      } else if (key === 'Enter' || event.code === 'NumpadEnter') {
        if (event.shiftKey) {
          applyValue();
        } else {
          pressEquals();
        }
      } else if (key === '=') {
        pressEquals();
      } else if (key === 'Backspace') {
        state.display = state.waitingForOperand ? '0' : state.display.slice(0, -1) || '0';
        updateDisplay();
      } else if (key === 'Delete' || key.toLowerCase() === 'c') {
        state.display = '0';
        state.accumulator = null;
        state.operator = null;
        state.waitingForOperand = false;
        updateDisplay();
      } else {
        return;
      }

      event.preventDefault();
    });

    modalElement.addEventListener('hidden.bs.modal', function () {
      if (parentModalElement && parentModal) {
        var input = activeInput;
        parentModalElement.addEventListener('shown.bs.modal', function () {
          if (input) { input.focus(); }
        }, { once: true });
        parentModal.show();
        parentModalElement = null;
        parentModal = null;
      } else if (activeInput) {
        activeInput.focus();
      }
      activeInput = null;
    });
  }

  document.addEventListener('click', function (event) {
    var trigger = event.target.closest('[data-calculator-trigger]');
    if (trigger) {
      event.preventDefault();
      var selector = trigger.getAttribute('data-calculator-trigger');
      var target = selector
        ? document.querySelector(selector)
        : trigger.closest('.input-group')?.querySelector('[data-calculator]');
      if (!modal) { createModal(); }
      open(target);
      return;
    }

    var input = event.target.closest('[data-calculator]');
    if (input) {
      if (!modal) { createModal(); }
      open(input);
    }
  });

  document.addEventListener('input', function (event) {
    if (event.target.matches('[data-calculator]')) {
      event.target.setCustomValidity('');
    }
  });

  document.addEventListener('blur', function (event) {
    if (event.target.matches('[data-calculator]')) {
      formatInput(event.target);
    }
  }, true);

  document.addEventListener('submit', function (event) {
    var inputs = event.target.querySelectorAll('[data-calculator]');
    inputs.forEach(function (input) {
      if (!input.value.trim()) { return; }
      var value = parseValue(input.value, input);
      if (value === null) {
        input.setCustomValidity('Masukkan angka yang valid.');
        event.preventDefault();
        input.reportValidity();
        return;
      }
      if (!validateRange(input, value, true)) {
        event.preventDefault();
        return;
      }
      input.value = formatInputValue(input, value);
    });
  }, true);
})(window, document);
