document.addEventListener('DOMContentLoaded', () => {
    // 1. Sidebar colapsable para móvil y tablet
    const toggleBtn = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('appSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');

    const closeSidebar = () => {
        sidebar?.classList.remove('open');
        backdrop?.classList.remove('open');
    };

    toggleBtn?.addEventListener('click', () => {
        sidebar?.classList.toggle('open');
        backdrop?.classList.toggle('open');
    });

    backdrop?.addEventListener('click', closeSidebar);

    // 2. Modales: SOLO se cierran con los botones Cerrar / Cancelar (NO al hacer clic afuera)
    const openModal = (id) => {
        const modal = document.getElementById(id);
        if (modal) {
            modal.classList.add('open');
            closeSidebar();
        }
    };

    const closeModal = (modalEl) => {
        modalEl?.classList.remove('open');
    };

    document.querySelectorAll('[data-open-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = btn.getAttribute('data-open-modal');
            if (target) openModal(target);
        });
    });

    document.querySelectorAll('[data-close-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            closeModal(btn.closest('.modal-backdrop'));
        });
    });

    // 3. Cargar datos en Modal Editar Estudiante
    document.querySelectorAll('[data-edit-student]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const modal = document.getElementById('modalEditarEstudiante');
            const form = document.getElementById('formEditarEstudiante');
            if (!modal || !form) return;

            form.action = btn.getAttribute('data-action') || '';
            document.getElementById('edit_est_apellidos').value = btn.getAttribute('data-apellidos') || '';
            document.getElementById('edit_est_nombres').value = btn.getAttribute('data-nombres') || '';
            document.getElementById('edit_est_rude').value = btn.getAttribute('data-rude') || '';
            document.getElementById('edit_est_genero').value = btn.getAttribute('data-genero') || '';
            document.getElementById('edit_est_tel').value = btn.getAttribute('data-telefono') || '';
            document.getElementById('edit_est_dir').value = btn.getAttribute('data-direccion') || '';

            openModal('modalEditarEstudiante');
        });
    });

    // 4. Sincronizar límite máximo entero de actividad con la dimensión seleccionada (10 / 45 / 40 / 5)
    const criterioSelect = document.getElementById('criterio');
    const puntajeMaxInput = document.getElementById('puntaje_maximo');
    const criterioCaps = { ser: 10, saber: 45, hacer: 40, autoevaluacion: 5 };

    if (criterioSelect && puntajeMaxInput) {
        const syncCriterioMax = () => {
            const cap = criterioCaps[criterioSelect.value] ?? 45;
            puntajeMaxInput.max = String(cap);
            puntajeMaxInput.value = String(cap);
        };
        syncCriterioMax();
        criterioSelect.addEventListener('change', syncCriterioMax);
    }

    // 5. Mostrar / ocultar contraseña en Login
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-toggle-password');
            const input = document.getElementById(targetId);
            if (!input) return;

            const isPassword = input.getAttribute('type') === 'password';
            input.setAttribute('type', isPassword ? 'text' : 'password');
            btn.setAttribute('aria-pressed', isPassword ? 'true' : 'false');
            btn.title = isPassword ? 'Ocultar contraseña' : 'Mostrar contraseña';
        });
    });

    // 6. Ayuda de acceso rápido en Login
    const helpBtn = document.getElementById('loginHelpToggle');
    const demoDrawer = document.getElementById('loginDemoDrawer');
    helpBtn?.addEventListener('click', () => {
        demoDrawer?.classList.toggle('open');
    });

    document.querySelectorAll('[data-demo-fill]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const loginInput = document.getElementById('login');
            const passInput = document.getElementById('password');
            if (loginInput && passInput) {
                loginInput.value = btn.getAttribute('data-demo-user') || '';
                passInput.value = btn.getAttribute('data-demo-pass') || '';
            }
        });
    });

    // 7. Cerrar alertas flash descartables
    document.querySelectorAll('[data-dismiss-alert]').forEach((btn) => {
        btn.addEventListener('click', () => {
            btn.closest('.sisep-flash-success')?.remove();
        });
    });

    // 8. Actualización visual instantánea en selects de asistencia
    const syncAttendanceClass = (select) => {
        select.classList.remove('att-presente', 'att-falta', 'att-atraso', 'att-licencia');
        if (select.value) {
            select.classList.add(`att-${select.value}`);
        }
    };

    document.querySelectorAll('.att-select').forEach((select) => {
        syncAttendanceClass(select);
        select.addEventListener('change', () => syncAttendanceClass(select));
    });

    // 9. Validación estricta: SOLO enteros (1..max), SIN 0, SIN decimales + vista previa en Hoja 3
    const recalcRowPreview = (row) => {
        const inputs = row.querySelectorAll('.excel-grade-input[data-criterio]');
        if (!inputs.length) return;

        const notaMinima = parseInt(row.getAttribute('data-nota-minima') || '51', 10);
        const grupos = { ser: [], saber: [], hacer: [], autoevaluacion: [] };
        inputs.forEach((inp) => {
            const raw = inp.value.trim();
            if (raw === '') {
                inp.classList.remove('input-invalid');
                inp.title = '';
                return;
            }
            const max = parseInt(inp.getAttribute('data-max') || '100', 10);
            const crit = inp.getAttribute('data-criterio');
            const isInt = /^\d+$/.test(raw);
            const val = isInt ? parseInt(raw, 10) : NaN;

            if (!isInt || Number.isNaN(val) || val < 1 || val > max) {
                inp.classList.add('input-invalid');
                inp.title = `Solo números enteros entre 1 y ${max} puntos (no se acepta 0 ni decimales).`;
            } else {
                inp.classList.remove('input-invalid');
                inp.title = '';
                if (max > 0 && grupos[crit]) {
                    grupos[crit].push(val / max);
                }
            }
        });

        let total = 0;
        let maestro = 0;
        let hayMaestro = false;
        let hayNotas = false;

        Object.keys(criterioCaps).forEach((crit) => {
            const cell = row.querySelector(`[data-dim-out="${crit}"]`);
            const arr = grupos[crit];
            if (arr.length > 0) {
                const avgRatio = arr.reduce((a, b) => a + b, 0) / arr.length;
                const pts = Math.round(avgRatio * criterioCaps[crit]);
                total += pts;
                hayNotas = true;
                if (crit !== 'autoevaluacion') {
                    maestro += pts;
                    hayMaestro = true;
                }
                if (cell) cell.textContent = String(pts);
            } else if (cell) {
                cell.textContent = '—';
            }
        });

        const maestroEl = row.querySelector('[data-maestro-out]');
        if (maestroEl) {
            maestroEl.textContent = hayMaestro ? String(Math.min(95, maestro)) : '—';
        }

        const totalEl = row.querySelector('[data-total-out]');
        const estadoEl = row.querySelector('[data-estado-out]');
        if (totalEl) {
            if (hayNotas) {
                const totalAcotado = Math.min(100, total);
                totalEl.textContent = String(totalAcotado);
                totalEl.style.color = totalAcotado >= notaMinima ? 'var(--green-700)' : 'var(--red-700)';
                if (estadoEl) {
                    estadoEl.textContent = totalAcotado >= notaMinima ? 'APROBADO' : 'REPROBADO';
                    estadoEl.style.color = totalAcotado >= notaMinima ? 'var(--green-700)' : 'var(--red-700)';
                }
            } else {
                totalEl.textContent = '—';
                if (estadoEl) {
                    estadoEl.textContent = 'SIN NOTAS';
                    estadoEl.style.color = 'var(--text-light)';
                }
            }
        }
    };

    document.querySelectorAll('tr[data-grade-row]').forEach((row) => {
        row.querySelectorAll('.excel-grade-input[data-criterio]').forEach((inp) => {
            inp.addEventListener('input', () => recalcRowPreview(row));
        });
    });

    const gradesForm = document.getElementById('formGuardarNotas');
    gradesForm?.addEventListener('submit', (e) => {
        const invalidInputs = gradesForm.querySelectorAll('.excel-grade-input.input-invalid');
        if (invalidInputs.length > 0) {
            e.preventDefault();
            alert('Las calificaciones deben ser números enteros entre 1 y el tope de cada criterio (Ser 10, Saber 45, Hacer 40, Autoevaluación 5). No se permiten decimales ni 0.');
            invalidInputs[0].focus();
        }
    });
});
