/* ============================================
   PAGO MODAL v2 - Pagos Combinados
   ============================================ */

(function() {
    'use strict';

    var state = {
        total: 0,
        pagos: [],
        nextId: 1
    };

    var overlay, loading;
    var resumenBoleta, resumenCliente, resumenTotal;
    var pendienteValue, vueltoValue;
    var pagoList, btnAdd;
    var btnConfirmar, btnCancelar, btnCerrar;

    function init() {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', setup);
        } else {
            setup();
        }
    }

    function setup() {
        overlay = document.getElementById('pago_overlay');
        if (!overlay) return;

        loading = overlay.querySelector('.pago-loading');
        resumenBoleta = document.getElementById('pago_resumen_boleta');
        resumenCliente = document.getElementById('pago_resumen_cliente');
        resumenTotal = document.getElementById('pago_resumen_total');
        pendienteValue = document.getElementById('pago_pendiente_value');
        vueltoValue = document.getElementById('pago_vuelto_value');
        pagoList = document.getElementById('pago_list');
        btnAdd = document.getElementById('pago_btn_add');
        btnConfirmar = document.getElementById('pago_btn_confirmar');
        btnCancelar = document.getElementById('pago_btn_cancelar');
        btnCerrar = document.getElementById('pago_btn_cerrar');

        bindEvents();
    }

    function bindEvents() {
        if (btnCerrar) btnCerrar.addEventListener('click', closeModal);
        if (btnCancelar) btnCancelar.addEventListener('click', closeModal);
        if (btnAdd) btnAdd.addEventListener('click', addPagoLine);

        if (overlay) {
            overlay.addEventListener('click', function(e) {
                if (e.target === overlay) closeModal();
            });
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && overlay && overlay.classList.contains('active')) {
                closeModal();
            }
        });

        if (btnConfirmar) {
            btnConfirmar.addEventListener('click', confirmarPago);
        }
    }

    // === Public API ===
    window.PagoModal = {
        open: openModal,
        close: closeModal
    };

    function openModal(total, boleta, cliente) {
        if (!overlay) return;

        state.total = total || 0;
        state.pagos = [];
        state.nextId = 1;

        if (resumenBoleta) resumenBoleta.textContent = boleta || '-';
        if (resumenCliente) resumenCliente.textContent = cliente || '-';
        if (resumenTotal) resumenTotal.textContent = formatMoney(total);

        pagoList.innerHTML = '';
        addPagoLine();
        recalcular();

        overlay.classList.add('active');
        document.body.style.overflow = 'hidden';

        // Focus primer monto
        var firstMonto = pagoList.querySelector('.pago-line-monto');
        if (firstMonto) firstMonto.focus();
    }

    function closeModal() {
        if (!overlay) return;
        overlay.classList.remove('active');
        document.body.style.overflow = '';
    }

    // === Agregar fila de pago ===
    function addPagoLine() {
        var remaining = getRemaining();
        var id = state.nextId++;

        var line = document.createElement('div');
        line.className = 'pago-line';
        line.dataset.id = id;

        line.innerHTML =
            '<select class="pago-line-metodo" data-id="' + id + '">' +
                '<option value="efectivo">Efectivo</option>' +
                '<option value="tarjeta">Tarjeta</option>' +
                '<option value="transferencia">Transf.</option>' +
                '<option value="cheque">Cheque</option>' +
            '</select>' +
            '<input type="number" class="pago-line-monto" data-id="' + id + '" placeholder="0" min="0" value="' + Math.max(0, remaining) + '">' +
            '<input type="text" class="pago-line-ref hidden" data-id="' + id + '" placeholder="Nro.">' +
            '<button type="button" class="pago-line-del" data-id="' + id + '" title="Eliminar">&times;</button>';

        pagoList.appendChild(line);

        // Bind events de la fila
        var selMetodo = line.querySelector('.pago-line-metodo');
        var inputMonto = line.querySelector('.pago-line-monto');
        var inputRef = line.querySelector('.pago-line-ref');
        var btnDel = line.querySelector('.pago-line-del');

        selMetodo.addEventListener('change', function() {
            var metodo = this.value;
            inputRef.classList.toggle('hidden', metodo === 'efectivo' || metodo === 'tarjeta');
            recalcular();
        });

        inputMonto.addEventListener('input', function() {
            recalcular();
        });

        inputRef.addEventListener('input', function() {
            recalcular();
        });

        btnDel.addEventListener('click', function() {
            if (state.pagos.length <= 1) return;
            line.remove();
            recalcular();
        });

        recalcular();
    }

    // === Recalcular totales ===
    function recalcular() {
        state.pagos = [];
        var lines = pagoList.querySelectorAll('.pago-line');

        lines.forEach(function(line) {
            var metodo = line.querySelector('.pago-line-metodo').value;
            var monto = parseFloat(line.querySelector('.pago-line-monto').value) || 0;
            var ref = line.querySelector('.pago-line-ref').value.trim();

            state.pagos.push({
                metodo: metodo,
                monto: monto,
                referencia: ref
            });
        });

        var totalPagos = 0;
        state.pagos.forEach(function(p) { totalPagos += p.monto; });

        var remaining = state.total - totalPagos;
        var change = totalPagos > state.total ? totalPagos - state.total : 0;

        // Actualizar UI
        if (pendienteValue) {
            pendienteValue.textContent = formatMoney(Math.max(0, remaining));
            pendienteValue.style.color = remaining > 0 ? '#ba1a1a' : '#00310c';
        }

        var boxVuelto = document.getElementById('pago_vuelto_box');
        if (boxVuelto) {
            boxVuelto.style.display = change > 0 ? 'block' : 'none';
            if (vueltoValue) vueltoValue.textContent = formatMoney(change);
        }

        // Habilitar/deshabilitar confirmar
        if (btnConfirmar) {
            var hasPaylines = state.pagos.length > 0 && totalPagos > 0;
            var refsOk = state.pagos.every(function(p) {
                if (p.monto <= 0) return true;
                if (p.metodo === 'transferencia' || p.metodo === 'cheque') {
                    return p.referencia.length > 0;
                }
                return true;
            });
            btnConfirmar.disabled = !(hasPaylines && refsOk);
        }
    }

    function getRemaining() {
        var total = 0;
        state.pagos.forEach(function(p) { total += p.monto; });
        return Math.max(0, state.total - total);
    }

    // === Confirmar Pago ===
    function confirmarPago() {
        if (btnConfirmar.disabled) return;

        showLoading(true);

        var pagoData = {
            total: state.total,
            pagos: state.pagos.slice()
        };

        if (typeof window.onPagoConfirmado === 'function') {
            window.onPagoConfirmado(pagoData);
        }

        setTimeout(function() {
            showLoading(false);
            closeModal();
        }, 400);
    }

    // === Helpers ===
    function showLoading(show) {
        if (loading) loading.classList.toggle('active', show);
    }

    function formatMoney(num) {
        return Number(num).toLocaleString('es-PY');
    }

    init();

})();
