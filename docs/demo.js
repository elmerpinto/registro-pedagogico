(() => {
    const STORAGE_KEY = 'rpc_demo_v1';
    const CRITERIO_CAPS = { ser: 10, saber: 45, hacer: 40, autoevaluacion: 5 };
    const CRITERIO_LABELS = {
        ser: 'Ser (10 pts)',
        saber: 'Saber (45 pts)',
        hacer: 'Hacer (40 pts)',
        autoevaluacion: 'Autoevaluación (5 pts)',
    };
    const ANIOS_LABEL = {
        1: '1° de Secundaria',
        2: '2° de Secundaria',
        3: '3° de Secundaria',
        4: '4° de Secundaria',
        5: '5° de Secundaria',
        6: '6° de Secundaria',
    };

    const MESES = [
        'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
        'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre',
    ];

    const uid = () => Date.now() + Math.floor(Math.random() * 10000);
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const norm = (s) => String(s ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();

    function seedInitialState() {
        const now = new Date();
        const anio = now.getFullYear();
        const mes = now.getMonth() + 1;

        const estudiantes6A = [
            { id: 1, apellidos: 'Alarcón Mendoza', nombres: 'Lucía Fernanda', codigo_rude: '80980020001', genero: 'F', telefono: '72100201', direccion: 'Av. Principal #124', base: 94, perfil: 'excelente' },
            { id: 2, apellidos: 'Benítez Cuéllar', nombres: 'Mateo Alejandro', codigo_rude: '80980020002', genero: 'M', telefono: '72100202', direccion: 'Calle Sucre #45', base: 89, perfil: 'excelente' },
            { id: 3, apellidos: 'Camacho Rivera', nombres: 'Valentina Sofía', codigo_rude: '80980020003', genero: 'F', telefono: '72100203', direccion: 'Barrio Central #89', base: 92, perfil: 'excelente' },
            { id: 4, apellidos: 'Delgado Zeballos', nombres: 'Sebastián Andrés', codigo_rude: '80980020004', genero: 'M', telefono: '72100204', direccion: 'Zona Norte s/n', base: 76, perfil: 'regular' },
            { id: 5, apellidos: 'Escalante Paz', nombres: 'Camila Belén', codigo_rude: '80980020005', genero: 'F', telefono: '72100205', direccion: 'Av. América #312', base: 87, perfil: 'buena' },
            { id: 6, apellidos: 'Flores Justiniano', nombres: 'Diego Armando', codigo_rude: '80980020006', genero: 'M', telefono: '72100206', direccion: 'Calle Bolívar #19', base: 46, perfil: 'riesgo' },
            { id: 7, apellidos: 'Guzmán Tapia', nombres: 'Adriana Nicole', codigo_rude: '80980020007', genero: 'F', telefono: '72100207', direccion: 'Urb. Los Pinos #7', base: 91, perfil: 'excelente' },
            { id: 8, apellidos: 'Jiménez Rocha', nombres: 'Rodrigo Fabián', codigo_rude: '80980020008', genero: 'M', telefono: '72100208', direccion: 'Zona Sur #54', base: 43, perfil: 'critico' },
        ];

        const estudiantes5B = [
            { id: 11, apellidos: 'Aguilar Céspedes', nombres: 'Paola Andrea', codigo_rude: '80980010001', genero: 'F', telefono: '72100101', direccion: 'Av. Central #10', base: 90, perfil: 'excelente' },
            { id: 12, apellidos: 'Bravo Hinojosa', nombres: 'Lucas Emiliano', codigo_rude: '80980010002', genero: 'M', telefono: '72100102', direccion: 'Calle Junín #22', base: 84, perfil: 'buena' },
            { id: 13, apellidos: 'Castillo Ortiz', nombres: 'Renata Milagros', codigo_rude: '80980010003', genero: 'F', telefono: '72100103', direccion: 'Barrio Jardín #8', base: 93, perfil: 'excelente' },
            { id: 14, apellidos: 'Dávila Torrico', nombres: 'Santiago Nicolás', codigo_rude: '80980010004', genero: 'M', telefono: '72100104', direccion: 'Zona Este #14', base: 48, perfil: 'riesgo' },
        ];

        const buildSeededCourse = (id, anioEsc, paralelo, codigo, rawEsts) => {
            const trimestres = [
                { id: `${id}-t1`, codigo: 'T1', nombre: 'Primer Trimestre', orden: 1 },
                { id: `${id}-t2`, codigo: 'T2', nombre: 'Segundo Trimestre', orden: 2 },
                { id: `${id}-t3`, codigo: 'T3', nombre: 'Tercer Trimestre', orden: 3 },
            ];
            const asistencias = {};
            const diasMes = new Date(anio, mes, 0).getDate();
            let diasHab = [];
            for (let d = 1; d <= diasMes && diasHab.length < 8; d++) {
                const dt = new Date(anio, mes - 1, d);
                if (dt.getDay() !== 0 && dt.getDay() !== 6) {
                    diasHab.push(`${anio}-${String(mes).padStart(2, '0')}-${String(d).padStart(2, '0')}`);
                }
            }
            rawEsts.forEach((est, eIdx) => {
                asistencias[est.id] = {};
                diasHab.forEach((f, dIdx) => {
                    let st = 'presente';
                    if (est.perfil === 'regular' && (dIdx === 2 || dIdx === 6)) st = 'falta';
                    if (est.perfil === 'riesgo' && [1, 3, 5].includes(dIdx)) st = 'falta';
                    if (est.perfil === 'critico' && [0, 2, 4, 5, 7].includes(dIdx)) st = 'falta';
                    if (est.perfil === 'buena' && dIdx === (eIdx % 7)) st = 'licencia';
                    asistencias[est.id][f] = st;
                });
            });

            const actividades = [
                { id: `${id}-ev1`, trimestreId: trimestres[0].id, titulo: 'Puntualidad y Respeto', criterio: 'ser', max: 10 },
                { id: `${id}-ev2`, trimestreId: trimestres[0].id, titulo: 'Examen Parcial', criterio: 'saber', max: 45 },
                { id: `${id}-ev3`, trimestreId: trimestres[0].id, titulo: 'Práctica en Aula', criterio: 'hacer', max: 40 },
                { id: `${id}-ev4`, trimestreId: trimestres[0].id, titulo: 'Autoevaluación', criterio: 'autoevaluacion', max: 5 },
            ];

            const notas = {};
            rawEsts.forEach((est, eIdx) => {
                notas[est.id] = {};
                actividades.forEach((ev, aIdx) => {
                    const varPct = ((eIdx * 3 + aIdx * 5) % 7) - 3;
                    const pct = Math.max(25, Math.min(100, est.base + varPct));
                    notas[est.id][ev.id] = Math.max(1, Math.min(ev.max, Math.round((pct / 100) * ev.max)));
                });
            });

            return {
                id,
                codigo,
                anio_escolaridad: anioEsc,
                nombre: ANIOS_LABEL[anioEsc],
                paralelo,
                nivel: 'Educación Secundaria Comunitaria Productiva',
                gestion: anio,
                turno: 'Mañana',
                nota_aprobacion: 51,
                umbral_asistencia_minima: 80,
                estudiantes: rawEsts.map(({ id: eid, apellidos, nombres, codigo_rude, genero, telefono, direccion }) => ({
                    id: eid, apellidos, nombres, codigo_rude, genero, telefono, direccion,
                })),
                trimestres,
                asistencias,
                actividades,
                notas,
            };
        };

        return {
            user: null,
            config: {
                nombre_docente: 'Prof. Valeria Rojas Paredes',
                especialidad: 'Matemática',
                unidad_educativa: 'U.E. Técnico Humanística Simón Bolívar',
                distrito_educativo: 'Distrito Educativo Central',
                director: 'Lic. Carlos Mendoza Quispe',
                gestion_actual: anio,
            },
            cursos: [
                buildSeededCourse(1, 5, 'B', '5TO-SEC-B', estudiantes5B),
                buildSeededCourse(2, 6, 'A', '6TO-SEC-A', estudiantes6A),
            ],
            planificaciones: [],
        };
    }

    function loadState() {
        try {
            const raw = localStorage.getItem(STORAGE_KEY);
            if (raw) return JSON.parse(raw);
        } catch (_) {}
        const init = seedInitialState();
        saveState(init);
        return init;
    }

    function saveState(st) {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(st));
    }

    let state = loadState();
    let route = { page: state.user ? 'dashboard' : 'login', cursoId: 2, tab: 'nomina', trimId: null, anio: new Date().getFullYear(), mes: new Date().getMonth() + 1, planId: null };
    let flashMsg = null;

    function sortedCursos() {
        return [...state.cursos].sort((a, b) =>
            (b.gestion - a.gestion) || (a.anio_escolaridad - b.anio_escolaridad) || a.paralelo.localeCompare(b.paralelo)
        );
    }

    function sortedEstudiantes(curso) {
        return [...curso.estudiantes].sort((a, b) => {
            const c = norm(a.apellidos).localeCompare(norm(b.apellidos));
            return c !== 0 ? c : norm(a.nombres).localeCompare(norm(b.nombres));
        });
    }

    function valoracionCualitativa(nota) {
        if (nota === null) return '';
        if (nota >= 85) return 'DP';
        if (nota >= 69) return 'DO';
        if (nota >= 51) return 'DA';
        return 'ED';
    }

    function calcTrimestreEstudiante(curso, estId, trimId) {
        const evals = curso.actividades.filter((a) => a.trimestreId === trimId);
        const estNotas = curso.notas[estId] || {};
        const dims = { ser: null, saber: null, hacer: null, autoevaluacion: null };
        let suma = 0, maestro = 0, hay = false, hayM = false;

        Object.keys(CRITERIO_CAPS).forEach((crit) => {
            const cap = CRITERIO_CAPS[crit];
            const evs = evals.filter((e) => e.criterio === crit);
            const ratios = [];
            evs.forEach((ev) => {
                const v = estNotas[ev.id];
                if (v !== undefined && v !== null && v !== '') {
                    ratios.push(Math.min(1, Math.max(0, Number(v) / Number(ev.max || cap))));
                }
            });
            if (ratios.length > 0) {
                const pts = Math.round((ratios.reduce((a, b) => a + b, 0) / ratios.length) * cap);
                dims[crit] = pts;
                suma += pts;
                hay = true;
                if (crit !== 'autoevaluacion') {
                    maestro += pts;
                    hayM = true;
                }
            }
        });

        const total = hay ? Math.min(100, suma) : null;
        return {
            dimensiones: dims,
            evaluacion_maestro: hayM ? Math.min(95, maestro) : null,
            autoevaluacion: dims.autoevaluacion,
            total,
            cualitativa: valoracionCualitativa(total),
            aprobado: total !== null ? total >= Number(curso.nota_aprobacion || 51) : null,
        };
    }

    function calcAsistenciaEstudiante(curso, estId, filterPrefix = null) {
        const reg = curso.asistencias[estId] || {};
        let p = 0, f = 0, a = 0, l = 0;
        Object.entries(reg).forEach(([fecha, st]) => {
            if (filterPrefix && !fecha.startsWith(filterPrefix)) return;
            if (st === 'presente') p++;
            else if (st === 'falta') f++;
            else if (st === 'atraso') a++;
            else if (st === 'licencia') l++;
        });
        const total = p + f + a + l;
        const pct = total > 0 ? Math.round(((p + a + l) / total) * 10000) / 100 : 100;
        return { p, f, a, l, total, pct, riesgo: total > 0 && pct < Number(curso.umbral_asistencia_minima || 80) };
    }

    function calcCentralizadorCurso(curso) {
        const ests = sortedEstudiantes(curso);
        const filas = ests.map((est) => {
            const trims = {};
            const vals = [];
            curso.trimestres.forEach((t) => {
                const c = calcTrimestreEstudiante(curso, est.id, t.id);
                trims[t.id] = c;
                if (c.total !== null) vals.push(c.total);
            });
            const anual = vals.length > 0 ? Math.round(vals.reduce((a, b) => a + b, 0) / vals.length) : null;
            const asist = calcAsistenciaEstudiante(curso, est.id);
            const estado = anual === null ? 'SIN NOTAS' : (anual >= Number(curso.nota_aprobacion || 51) ? 'APROBADO' : 'REPROBADO');
            return { est, trims, anual, cualitativa: valoracionCualitativa(anual), asist, estado };
        });

        const top5 = [...filas]
            .filter((f) => f.anual !== null)
            .sort((a, b) => (b.anual - a.anual) || (b.asist.pct - a.asist.pct))
            .slice(0, 5);

        const alertas = filas
            .filter((f) => (f.anual !== null && f.anual < Number(curso.nota_aprobacion || 51)) || f.asist.riesgo || f.asist.f >= 3)
            .map((f) => {
                const motivos = [];
                if (f.anual !== null && f.anual < Number(curso.nota_aprobacion || 51)) motivos.push(`Promedio anual (${f.anual}) debajo del mínimo (${curso.nota_aprobacion})`);
                if (f.asist.riesgo) motivos.push(`Asistencia (${f.asist.pct}%) debajo del umbral (${curso.umbral_asistencia_minima}%)`);
                if (f.asist.f >= 3) motivos.push(`${f.asist.f} faltas acumuladas`);
                return { nombre: `${f.est.apellidos} ${f.est.nombres}`, motivos, critico: f.anual !== null && f.anual < Number(curso.nota_aprobacion || 51) && f.asist.riesgo };
            });

        const validAnual = filas.filter((f) => f.anual !== null).map((f) => f.anual);
        const promCurso = validAnual.length > 0 ? Math.round((validAnual.reduce((a, b) => a + b, 0) / validAnual.length) * 100) / 100 : null;
        const asistProm = filas.length > 0 ? Math.round((filas.reduce((s, f) => s + f.asist.pct, 0) / filas.length) * 100) / 100 : 100;

        return { filas, top5, alertas, promCurso, asistProm };
    }

    // Generador real de Word (.docx) en el navegador (ZIP STORE + XML Carta Vertical)
    function generarDocxEnNavegador(pdc) {
        const crcTable = new Uint32Array(256);
        for (let n = 0; n < 256; n++) {
            let c = n;
            for (let k = 0; k < 8; k++) c = (c & 1) ? (0xedb88320 ^ (c >>> 1)) : (c >>> 1);
            crcTable[n] = c >>> 0;
        }
        const crc32 = (u8) => {
            let crc = 0xffffffff;
            for (let i = 0; i < u8.length; i++) crc = crcTable[(crc ^ u8[i]) & 0xff] ^ (crc >>> 8);
            return (crc ^ 0xffffffff) >>> 0;
        };
        const escXml = (v) => String(v ?? '').replace(/[\u0000-\u0008\u000B\u000C\u000E-\u001F]/g, '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        const run = (t, bold = false, sz = 20) => `<w:r><w:rPr><w:rFonts w:ascii="Century Gothic" w:hAnsi="Century Gothic" w:cs="Century Gothic"/>${bold ? '<w:b/><w:bCs/>' : ''}<w:sz w:val="${sz}"/><w:szCs w:val="${sz}"/></w:rPr><w:t xml:space="preserve">${escXml(t)}</w:t></w:r>`;
        const para = (r, align = 'left', sa = 60, ind = '') => `<w:p><w:pPr><w:spacing w:after="${sa}" w:line="264" w:lineRule="auto"/>${ind}${align !== 'left' ? `<w:jc w:val="${align}"/>` : ''}</w:pPr>${r}</w:p>`;
        const cell = (body, w, fill = null) => `<w:tc><w:tcPr><w:tcW w:w="${w}" w:type="dxa"/>${fill ? `<w:shd w:val="clear" w:color="auto" w:fill="${fill}"/>` : ''}<w:vAlign w:val="top"/></w:tcPr>${body || para('')}</w:tc>`;
        const tbl = (widths, rows) => `<w:tbl><w:tblPr><w:tblW w:w="10224" w:type="dxa"/><w:tblBorders><w:top w:val="single" w:sz="4" w:space="0" w:color="000000"/><w:left w:val="single" w:sz="4" w:space="0" w:color="000000"/><w:bottom w:val="single" w:sz="4" w:space="0" w:color="000000"/><w:right w:val="single" w:sz="4" w:space="0" w:color="000000"/><w:insideH w:val="single" w:sz="4" w:space="0" w:color="000000"/><w:insideV w:val="single" w:sz="4" w:space="0" w:color="000000"/></w:tblBorders><w:tblLayout w:type="fixed"/><w:tblCellMar><w:top w:w="70" w:type="dxa"/><w:left w:w="90" w:type="dxa"/><w:bottom w:w="70" w:type="dxa"/><w:right w:w="90" w:type="dxa"/></w:tblCellMar></w:tblPr><w:tblGrid>${widths.map((w) => `<w:gridCol w:w="${w}"/>`).join('')}</w:tblGrid>${rows}</w:tbl>`;

        const ref = pdc.datos_referenciales;
        const refRows = [
            ['Distrito educativo', ref.distrito_educativo],
            ['Unidad educativa', ref.unidad_educativa],
            ['Año de escolaridad', ref.anio_escolaridad],
            ['Nivel', ref.nivel],
            ['Maestra/o', ref.maestra_o],
            ['Área', ref.area],
            ['Trimestre', ref.trimestre],
            ['Fecha', ref.fecha],
        ].map(([k, v]) => `<w:tr>${cell(para(run(k, true, 20), 'left', 0), 2500)}${cell(para(run(v, false, 20), 'left', 0), 7724)}</w:tr>`).join('');

        const f = pdc.filas[0];
        const hdrs = ['Objetivo de aprendizaje', 'Contenidos', 'Momentos del proceso formativo', 'Recursos', 'Criterios de evaluación'];
        const mw = [1750, 1450, 3524, 1450, 2050];
        const mainHdr = `<w:tr><w:trPr><w:tblHeader/></w:trPr>${hdrs.map((h, i) => cell(para(run(h, true, 20), 'center', 0), mw[i], 'D9E2F3')).join('')}</w:tr>`;
        const momXml = ['practica', 'teoria', 'valoracion', 'produccion'].map((k) => {
            const lbl = { practica: 'Práctica', teoria: 'Teoría', valoracion: 'Valoración', produccion: 'Producción' }[k];
            const m = f.momentos[k];
            return para(run(`${lbl} (${m.periodos}):`, true, 19) + run(' ' + m.texto, false, 19), 'left', 80);
        }).join('');
        const critXml = ['ser', 'saber', 'hacer'].map((k) => para(run(`${k.toUpperCase()}:`, true, 19) + run(' ' + f.criterios[k], false, 19), 'left', 80)).join('');
        const mainRow = `<w:tr>${cell(para(run(f.objetivo_aprendizaje, false, 19)), mw[0])}${cell(f.contenidos.map((c) => para(run('• ' + c, false, 19), 'left', 50)).join(''), mw[1])}${cell(momXml, mw[2])}${cell(f.recursos.map((r) => para(run('• ' + r, false, 19), 'left', 50)).join(''), mw[3])}${cell(critXml, mw[4])}</w:tr>`;

        const docXml = `<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>${para(run(`PLAN DE DESARROLLO CURRICULAR Nº ${pdc.numero_pdc}`, true, 24), 'center', 160)}${para(run('Datos referenciales', true, 22), 'left', 80)}${tbl([2500, 7724], refRows)}${para(run('Desarrollo', true, 22), 'left', 60)}${para(run('Objetivo holístico de nivel', true, 22), 'left', 60)}${para(run(pdc.objetivo_holistico, false, 20), 'both', 120)}${tbl(mw, mainHdr + mainRow)}${para('', 'left', 0)}<w:sectPr><w:pgSz w:w="12240" w:h="15840"/><w:pgMar w:top="1008" w:right="1008" w:bottom="1008" w:left="1008"/></w:sectPr></w:body></w:document>`;

        const entries = [
            { name: '[Content_Types].xml', content: '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>' },
            { name: '_rels/.rels', content: '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>' },
            { name: 'word/document.xml', content: docXml },
        ];

        const enc = new TextEncoder();
        const locals = [], centrals = [];
        let offset = 0;
        entries.forEach(({ name, content }) => {
            const nb = enc.encode(name), db = enc.encode(content), crc = crc32(db);
            const lh = new ArrayBuffer(30), lv = new DataView(lh);
            lv.setUint32(0, 0x04034b50, true); lv.setUint16(4, 20, true); lv.setUint16(6, 0x0800, true); lv.setUint16(8, 0, true);
            lv.setUint32(14, crc, true); lv.setUint32(18, db.length, true); lv.setUint32(22, db.length, true); lv.setUint16(26, nb.length, true);
            locals.push(new Uint8Array(lh), nb, db);

            const ch = new ArrayBuffer(46), cv = new DataView(ch);
            cv.setUint32(0, 0x02014b50, true); cv.setUint16(4, 20, true); cv.setUint16(6, 20, true); cv.setUint16(8, 0x0800, true);
            cv.setUint32(16, crc, true); cv.setUint32(20, db.length, true); cv.setUint32(24, db.length, true); cv.setUint16(28, nb.length, true);
            cv.setUint32(42, offset, true);
            centrals.push(new Uint8Array(ch), nb);
            offset += 30 + nb.length + db.length;
        });

        const cdSize = centrals.reduce((s, a) => s + a.length, 0);
        const eocd = new ArrayBuffer(22), ev = new DataView(eocd);
        ev.setUint32(0, 0x06054b50, true); ev.setUint16(8, entries.length, true); ev.setUint16(10, entries.length, true);
        ev.setUint32(12, cdSize, true); ev.setUint32(16, offset, true);

        const blob = new Blob([...locals, ...centrals, new Uint8Array(eocd)], {
            type: 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `PDC_${pdc.numero_pdc}_${pdc.datos_referenciales.anio_escolaridad.replace(/\s+/g, '_')}.docx`;
        a.click();
        setTimeout(() => URL.revokeObjectURL(url), 1000);
    }

    function openModal(id) {
        if (id === 'modalDatosGenerales') {
            document.getElementById('cfg_nombre_docente').value = state.config.nombre_docente;
            document.getElementById('cfg_especialidad').value = state.config.especialidad;
            document.getElementById('cfg_unidad_educativa').value = state.config.unidad_educativa;
            document.getElementById('cfg_distrito').value = state.config.distrito_educativo;
            document.getElementById('cfg_director').value = state.config.director;
            document.getElementById('cfg_gestion').value = state.config.gestion_actual;
        }
        if (id === 'modalNuevoCurso') {
            document.getElementById('nuevoCursoInfoInst').innerHTML = `<div><strong>Unidad Educativa:</strong> ${esc(state.config.unidad_educativa)}</div><div><strong>Área / Especialidad del Docente:</strong> ${esc(state.config.especialidad)}</div>`;
            document.getElementById('mc_gestion').value = state.config.gestion_actual;
        }
        if (id === 'modalAgentePlanificador') {
            document.getElementById('pdcInfoInst').innerHTML = `<strong>Datos capturados automáticamente:</strong> ${esc(state.config.unidad_educativa)} &bull; ${esc(state.config.distrito_educativo)} &bull; Maestra/o: <strong>${esc(state.config.nombre_docente)}</strong>`;
            document.getElementById('pdc_especialidad').value = state.config.especialidad || 'Matemática';
            document.getElementById('pdc_fecha').value = new Date().toLocaleDateString('es-BO');
            const c = state.cursos.find((x) => x.id === route.cursoId);
            if (c) document.getElementById('pdc_anio').value = c.nombre;
        }
        document.getElementById(id)?.classList.add('open');
    }

    function closeAllModals() {
        document.querySelectorAll('.modal-backdrop.open').forEach((m) => m.classList.remove('open'));
    }

    function render() {
        const root = document.getElementById('appRoot');
        if (!state.user) {
            root.innerHTML = renderLogin();
            bindLoginEvents();
            return;
        }
        root.innerHTML = renderShell();
        bindAppEvents();
    }

    function renderLogin() {
        return `
        <div class="login-wrapper">
            <section class="login-brand-panel">
                <div class="login-brand-center">
                    <img src="./images/escudo-institucional.svg" alt="Escudo Institucional" class="login-crest-img">
                    <h1 class="login-brand-title">Registro Pedagógico y Centralizador Académico</h1>
                    <p class="login-brand-gold">Sistema de Gestión Académica</p>
                    <p class="login-brand-sub">Plataforma Institucional &bull; Demo Interactiva Web</p>
                </div>
            </section>
            <main class="login-form-panel">
                <div class="login-card">
                    <div class="login-card-header">
                        <h2>Iniciar Sesión</h2>
                        <p>(Inicia sesión con tu correo y contraseña institucional)</p>
                    </div>
                    <div id="loginErrorBox"></div>
                    <form id="loginForm">
                        <div class="input-group-sisep">
                            <span class="input-addon-left">@</span>
                            <input id="loginInput" type="text" placeholder="Correo electrónico o usuario" required autofocus>
                        </div>
                        <div class="input-group-sisep">
                            <span class="input-addon-left">🔒</span>
                            <input id="passInput" type="password" placeholder="Contraseña" required>
                            <button type="button" class="input-addon-right-btn" id="togglePassBtn" title="Mostrar contraseña">👁</button>
                        </div>
                        <button type="submit" class="btn-login-portal">Ingresar al Portal</button>
                    </form>
                    <div class="login-aux-links">
                        <button type="button" id="loginHelpToggle" class="login-help-toggle">¿Has olvidado tu contraseña? / Ver accesos de prueba</button>
                        <div id="loginDemoDrawer" class="login-demo-drawer open">
                            <strong>Cuentas de prueba habilitadas:</strong>
                            <div style="margin-top:0.25rem;">Docente: <code>docente@colegio.edu</code> / <code>password</code></div>
                            <div>Dirección: <code>director@colegio.edu</code> / <code>password</code></div>
                            <div>
                                <button type="button" class="demo-fill-btn" data-fill="docente@colegio.edu">Cargar Docente</button>
                                <button type="button" class="demo-fill-btn" data-fill="director@colegio.edu">Cargar Dirección</button>
                            </div>
                        </div>
                    </div>
                </div>
                <footer class="login-copyright">Registro Pedagógico y Centralizador Académico &copy; ${new Date().getFullYear()}</footer>
            </main>
        </div>`;
    }

    function renderShell() {
        const cursos = sortedCursos();
        const curso = cursos.find((c) => c.id === route.cursoId) || cursos[0] || null;
        if (curso) route.cursoId = curso.id;

        let bodyHtml = '';
        if (route.page === 'dashboard') bodyHtml = renderDashboard(cursos);
        else if (route.page === 'cursos') bodyHtml = renderCursosIndex(cursos);
        else if (route.page === 'planificador') bodyHtml = renderPlanificadorWorkspace();
        else if (route.page === 'curso' && curso) bodyHtml = renderCursoPage(curso);
        else bodyHtml = renderDashboard(cursos);

        return `
        <div class="app-shell">
            <header class="topbar no-print">
                <div class="topbar-left">
                    <button type="button" class="menu-toggle-btn" id="sidebarToggle">☰</button>
                    <a href="#" class="brand-inline" data-nav="dashboard">
                        <img src="./images/escudo-institucional.svg" alt="Escudo" class="brand-crest-sm">
                        <span class="brand-text-wrap">
                            <span class="brand-name">${esc(state.config.unidad_educativa)}</span>
                            <span class="brand-sub">${esc(state.config.distrito_educativo)} &bull; Gestión ${state.config.gestion_actual}</span>
                        </span>
                    </a>
                </div>
                <div class="topbar-right">
                    <button type="button" class="btn-logout" data-open-modal="modalDatosGenerales">⚙ Mis Datos</button>
                    <div class="topbar-user-info">
                        <span class="topbar-avatar">${esc(state.config.nombre_docente.charAt(0).toUpperCase())}</span>
                        <div class="topbar-user-text">
                            <span class="topbar-user-name">${esc(state.config.nombre_docente)}</span>
                            <span class="topbar-user-role">${esc(state.config.especialidad)}</span>
                        </div>
                    </div>
                    <button type="button" class="btn-logout" id="logoutBtn">Salir</button>
                </div>
            </header>
            <div class="app-body">
                <div class="sidebar-backdrop" id="sidebarBackdrop"></div>
                <aside class="sidebar no-print" id="appSidebar">
                    <div class="sidebar-profile">
                        <div class="sidebar-avatar">${esc(state.config.nombre_docente.charAt(0).toUpperCase())}</div>
                        <div style="min-width:0;">
                            <div class="sidebar-greeting" style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">${esc(state.config.nombre_docente)}</div>
                            <div class="sidebar-role" style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">${esc(state.config.especialidad)}</div>
                        </div>
                    </div>
                    <nav class="sidebar-nav">
                        <div class="sidebar-section-title">Tablero Principal</div>
                        <a href="#" class="nav-link-side ${route.page === 'dashboard' ? 'active' : ''}" data-nav="dashboard">
                            <span class="nav-link-left"><span class="nav-icon-dot nav-icon-blue">⌂</span><span>Inicio</span></span>
                        </a>
                        <a href="#" class="nav-link-side ${route.page === 'cursos' ? 'active' : ''}" data-nav="cursos">
                            <span class="nav-link-left"><span class="nav-icon-dot nav-icon-teal">▤</span><span>Cursos Habilitados</span></span>
                            <span class="nav-link-code">${cursos.length}</span>
                        </a>
                        <button type="button" class="nav-link-side" data-open-modal="modalDatosGenerales" style="width:100%; border:none; background:transparent; cursor:pointer; text-align:left;">
                            <span class="nav-link-left"><span class="nav-icon-dot nav-icon-indigo">⚙</span><span>Datos Institucionales</span></span>
                        </button>
                        <a href="#" class="nav-link-side ${route.page === 'planificador' ? 'active' : ''}" data-nav="planificador">
                            <span class="nav-link-left"><span class="nav-icon-dot nav-icon-blue">🤖</span><span>Agente Planificador</span></span>
                            <span class="nav-link-code">PDC</span>
                        </a>

                        <div class="sidebar-section-title">Cursos Ordenados (${cursos.length})</div>
                        ${cursos.map((c) => `
                            <a href="#" class="nav-link-side ${route.page === 'curso' && route.cursoId === c.id ? 'active' : ''}" data-nav-curso="${c.id}" data-tab="nomina">
                                <span class="nav-link-left">
                                    <span class="nav-icon-dot nav-icon-indigo">${c.anio_escolaridad}</span>
                                    <span style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">${esc(c.nombre)} "${esc(c.paralelo)}"</span>
                                </span>
                                <span class="nav-link-code">${c.gestion}</span>
                            </a>
                        `).join('')}

                        ${curso ? `
                            <div class="sidebar-section-title">Hojas de ${esc(curso.codigo)}</div>
                            <a href="#" class="nav-link-side ${route.page === 'curso' && route.tab === 'nomina' ? 'active' : ''}" data-nav-curso="${curso.id}" data-tab="nomina"><span class="nav-link-left"><span class="nav-icon-dot nav-icon-slate">1</span><span>Curso y Nómina</span></span></a>
                            <a href="#" class="nav-link-side ${route.page === 'curso' && route.tab === 'asistencia' ? 'active' : ''}" data-nav-curso="${curso.id}" data-tab="asistencia"><span class="nav-link-left"><span class="nav-icon-dot nav-icon-slate">2</span><span>Asistencia Mensual</span></span></a>
                            <a href="#" class="nav-link-side ${route.page === 'curso' && route.tab === 'notas' ? 'active' : ''}" data-nav-curso="${curso.id}" data-tab="notas"><span class="nav-link-left"><span class="nav-icon-dot nav-icon-slate">3</span><span>Calificaciones</span></span></a>
                            <a href="#" class="nav-link-side ${route.page === 'curso' && route.tab === 'centralizador' ? 'active' : ''}" data-nav-curso="${curso.id}" data-tab="centralizador"><span class="nav-link-left"><span class="nav-icon-dot nav-icon-teal">4</span><span>Centralizador</span></span></a>
                            <a href="#" class="nav-link-side ${route.page === 'curso' && route.tab === 'agentes' ? 'active' : ''}" data-nav-curso="${curso.id}" data-tab="agentes"><span class="nav-link-left"><span class="nav-icon-dot nav-icon-blue">5</span><span>Planificador PDC</span></span></a>
                        ` : ''}
                    </nav>
                    <div class="sidebar-footer">
                        <button type="button" class="btn-sidebar-logout" id="sidebarLogoutBtn"><span>↪</span><span>Cerrar Sesión</span></button>
                    </div>
                </aside>
                <main class="main-content">
                    ${flashMsg ? `<div class="sisep-flash-success no-print"><span>✔ ${esc(flashMsg)}</span><button type="button" class="sisep-flash-close" id="closeFlashBtn">&times;</button></div>` : ''}
                    ${bodyHtml}
                </main>
            </div>
        </div>`;
    }

    function renderDashboard(cursos) {
        const primer = cursos[0];
        const alertasAll = [];
        cursos.forEach((c) => {
            calcCentralizadorCurso(c).alertas.forEach((a) => alertasAll.push({ ...a, cursoNombre: `${c.nombre} "${c.paralelo}"` }));
        });

        return `
        <div class="sisep-top-row no-print">
            <div class="sisep-page-heading"><span style="color:var(--navy-700); font-size:1.25rem;">⊞</span><h1>Tablero Principal</h1><span class="subtitle">Gestión institucional organizada por Cursos y Hojas</span></div>
            <nav class="breadcrumb-bar"><span>USTED ESTÁ AQUÍ:</span><strong>Tablero</strong></nav>
        </div>
        <section class="sisep-welcome-card">
            <div class="sisep-welcome-header" style="justify-content:space-between;">
                <div><span>✔</span> <span>BIENVENIDO AL SISTEMA DE REGISTRO PEDAGÓGICO Y CENTRALIZADOR ACADÉMICO</span></div>
                <button type="button" class="btn btn-sm" style="background:rgba(255,255,255,0.2); color:#FFF; border:1px solid rgba(255,255,255,0.4);" data-open-modal="modalDatosGenerales">⚙ Editar Mis Datos / Institución</button>
            </div>
            <div class="sisep-welcome-body">
                <div class="sisep-welcome-subbar"><span>ⓘ</span> <span>Datos Generales del Docente y Unidad Educativa (aplicados a todo el registro)</span></div>
                <div class="sisep-welcome-grid">
                    <ul class="sisep-welcome-list">
                        <li><strong>Unidad Educativa:</strong> ${esc(state.config.unidad_educativa)} &bull; <strong>Distrito Educativo:</strong> ${esc(state.config.distrito_educativo)}</li>
                        <li><strong>Director(a):</strong> ${esc(state.config.director)} &bull; <strong>Docente:</strong> ${esc(state.config.nombre_docente)} (${esc(state.config.especialidad)}) &bull; <strong>Gestión:</strong> ${state.config.gestion_actual}</li>
                    </ul>
                    <img src="./images/escudo-institucional.svg" alt="Escudo" class="sisep-welcome-crest">
                </div>
            </div>
        </section>

        <section class="sisep-blue-section">
            <div class="sisep-blue-header"><span>⊞ Acciones Rápidas del Registro Pedagógico</span><span class="sisep-header-pill">Evaluación 10 / 45 / 40 / 5 pts</span></div>
            <div class="sisep-actions-grid">
                <button type="button" class="sisep-action-card" data-open-modal="modalDatosGenerales" style="text-align:left; cursor:pointer;">
                    <span class="sisep-action-icon icon-indigo">⚙</span>
                    <div><div class="sisep-action-title">Mis Datos e Institución</div><div class="sisep-action-desc">Docente, especialidad, Unidad Educativa, distrito y director</div></div>
                </button>
                <button type="button" class="sisep-action-card" data-open-modal="modalNuevoCurso" style="text-align:left; cursor:pointer;">
                    <span class="sisep-action-icon icon-rose">＋</span>
                    <div><div class="sisep-action-title">Crear Nuevo Curso (1° a 6°)</div><div class="sisep-action-desc">Año de escolaridad, paralelo y gestión</div></div>
                </button>
                <button type="button" class="sisep-action-card" data-open-modal="modalAgentePlanificador" style="text-align:left; cursor:pointer;">
                    <span class="sisep-action-icon icon-amber">🤖</span>
                    <div><div class="sisep-action-title">Agente Planificador (PDC)</div><div class="sisep-action-desc">Generar planificación curricular y descargar Word (.docx)</div></div>
                </button>
                ${primer ? `
                <a href="#" class="sisep-action-card" data-nav-curso="${primer.id}" data-tab="asistencia">
                    <span class="sisep-action-icon icon-green">✓</span>
                    <div><div class="sisep-action-title">Registrar Asistencia</div><div class="sisep-action-desc">Control diario y % automático (${esc(primer.nombre)} "${esc(primer.paralelo)}")</div></div>
                </a>
                <a href="#" class="sisep-action-card" data-nav-curso="${primer.id}" data-tab="notas">
                    <span class="sisep-action-icon icon-cyan">✎</span>
                    <div><div class="sisep-action-title">Cargar Calificaciones</div><div class="sisep-action-desc">Ser 10 • Saber 45 • Hacer 40 • Auto 5</div></div>
                </a>
                <a href="#" class="sisep-action-card" data-nav-curso="${primer.id}" data-tab="centralizador">
                    <span class="sisep-action-icon icon-blue">📊</span>
                    <div><div class="sisep-action-title">Centralizador Anual</div><div class="sisep-action-desc">1°, 2°, 3° Trimestre, Anual y Top 5</div></div>
                </a>` : ''}
            </div>
        </section>

        <div class="sisep-courses-header">
            <div><h2>🎓 Cursos Habilitados (Ordenados de 1° a 6° por Paralelo)</h2><p>Cada curso cuenta con accesos directos a Nómina, Asistencia, Calificaciones y Centralizador</p></div>
            <div style="display:flex; gap:0.5rem;"><button type="button" class="btn btn-primary btn-sm" data-open-modal="modalNuevoCurso">+ Crear Curso</button></div>
        </div>

        <div class="sisep-courses-grid">
            ${cursos.map((c, idx) => {
                const cent = calcCentralizadorCurso(c);
                return `
                <article class="sisep-course-card">
                    <div class="sisep-course-top">
                        <span style="font-weight:700; color:var(--text-light); font-size:0.8rem;">Curso N° ${idx + 1}</span>
                        <span class="badge badge-info">${c.estudiantes.length} Estudiantes</span>
                    </div>
                    <div style="font-weight:800; color:var(--navy-900); font-size:1.05rem; margin-bottom:0.2rem;">${esc(c.nombre)} "${esc(c.paralelo)}"</div>
                    <div style="font-size:0.78rem; color:var(--text-muted); margin-bottom:0.7rem;">${esc(c.codigo)} &bull; Gestión ${c.gestion} &bull; ${esc(c.turno)}</div>
                    <div style="display:flex; gap:0.85rem; flex-wrap:wrap; font-size:0.78rem; padding:0.5rem 0.65rem; background:#F8FAFC; border-radius:6px; margin-bottom:0.8rem;">
                        <span>Prom: <strong>${cent.promCurso !== null ? cent.promCurso : 'N/D'}</strong></span>
                        <span>Asist: <strong style="color:var(--green-700);">${cent.asistProm}%</strong></span>
                        <span>Alertas: <strong style="color:${cent.alertas.length > 0 ? 'var(--red-700)' : 'var(--green-700)'};">${cent.alertas.length}</strong></span>
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.4rem;">
                        <a href="#" class="btn btn-outline btn-sm" data-nav-curso="${c.id}" data-tab="nomina">1. Nómina y Est.</a>
                        <a href="#" class="btn btn-outline btn-sm" data-nav-curso="${c.id}" data-tab="asistencia">2. Asistencia</a>
                        <a href="#" class="btn btn-accent btn-sm" data-nav-curso="${c.id}" data-tab="notas">3. Calificaciones</a>
                        <a href="#" class="btn btn-primary btn-sm" data-nav-curso="${c.id}" data-tab="centralizador">4. Centralizador</a>
                    </div>
                    <div style="margin-top:0.5rem; text-align:right;">
                        <button type="button" class="btn btn-danger-outline" data-delete-curso="${c.id}">Eliminar curso</button>
                    </div>
                </article>`;
            }).join('')}
        </div>`;
    }

    function renderCursosIndex(cursos) {
        return `
        <div class="sisep-top-row no-print">
            <div class="sisep-page-heading"><h1>🎓 Cursos Habilitados</h1><span class="subtitle">Ordenados por Año de Escolaridad (1° a 6°) y Paralelo</span></div>
            <button type="button" class="btn btn-primary" data-open-modal="modalNuevoCurso">+ Crear Nuevo Curso</button>
        </div>
        <section class="card">
            <div class="card-header"><h2 class="card-title">Listado Ordenado de Cursos (${cursos.length})</h2></div>
            <div class="card-body" style="padding:0;">
                <div class="table-responsive-sheet" style="border:none;">
                    <table class="sheet-table">
                        <thead><tr><th class="text-center">#</th><th>Año de Escolaridad</th><th>Paralelo</th><th>Gestión / Turno</th><th class="text-center">Estudiantes</th><th>Área / Especialidad</th><th class="text-right">Opciones</th></tr></thead>
                        <tbody>
                            ${cursos.map((c, idx) => `
                                <tr>
                                    <td class="text-center"><strong>${idx + 1}</strong></td>
                                    <td><strong>${esc(c.nombre)}</strong><div style="font-size:0.74rem; color:var(--text-light);">${esc(c.codigo)}</div></td>
                                    <td><span class="badge badge-info">"${esc(c.paralelo)}"</span></td>
                                    <td>${c.gestion} &bull; ${esc(c.turno)}</td>
                                    <td class="text-center"><strong>${c.estudiantes.length}</strong></td>
                                    <td>${esc(state.config.especialidad)}</td>
                                    <td class="text-right">
                                        <div style="display:inline-flex; gap:0.35rem; flex-wrap:wrap;">
                                            <a href="#" class="btn btn-outline btn-sm" data-nav-curso="${c.id}" data-tab="nomina">Nómina</a>
                                            <a href="#" class="btn btn-outline btn-sm" data-nav-curso="${c.id}" data-tab="asistencia">Asistencia</a>
                                            <a href="#" class="btn btn-accent btn-sm" data-nav-curso="${c.id}" data-tab="notas">Calificaciones</a>
                                            <a href="#" class="btn btn-primary btn-sm" data-nav-curso="${c.id}" data-tab="centralizador">Centralizador</a>
                                            <button type="button" class="btn btn-danger-outline" data-delete-curso="${c.id}">Eliminar</button>
                                        </div>
                                    </td>
                                </tr>`).join('')}
                        </tbody>
                    </table>
                </div>
            </div>
        </section>`;
    }

    function renderCursoHeader(curso) {
        return `
        <div class="page-header no-print" style="margin-bottom:0.85rem;">
            <div>
                <h1 class="page-title">${esc(curso.nombre)} "${esc(curso.paralelo)}" <span class="badge badge-info">${esc(curso.codigo)}</span></h1>
                <p class="page-subtitle">${esc(curso.nivel)} &bull; Gestión ${curso.gestion} &bull; Turno ${esc(curso.turno)} &bull; Área: <strong>${esc(state.config.especialidad)}</strong></p>
            </div>
        </div>
        <div class="sheet-tabs-wrap no-print">
            <nav class="sheet-tabs">
                <a href="#" class="sheet-tab ${route.tab === 'nomina' ? 'active' : ''}" data-nav-curso="${curso.id}" data-tab="nomina">Hoja 1: Curso y Nómina</a>
                <a href="#" class="sheet-tab ${route.tab === 'asistencia' ? 'active' : ''}" data-nav-curso="${curso.id}" data-tab="asistencia">Hoja 2: Asistencia Mensual</a>
                <a href="#" class="sheet-tab ${route.tab === 'notas' ? 'active' : ''}" data-nav-curso="${curso.id}" data-tab="notas">Hoja 3: Calificaciones (Trimestres)</a>
                <a href="#" class="sheet-tab ${route.tab === 'centralizador' ? 'active' : ''}" data-nav-curso="${curso.id}" data-tab="centralizador">Hoja 4: Centralizador Anual</a>
                <a href="#" class="sheet-tab ${route.tab === 'agentes' ? 'active' : ''}" data-nav-curso="${curso.id}" data-tab="agentes">Hoja 5: Agente Planificador (PDC)</a>
            </nav>
        </div>`;
    }

    function renderCursoPage(curso) {
        const hdr = renderCursoHeader(curso);
        if (route.tab === 'nomina') return hdr + renderHojaNomina(curso);
        if (route.tab === 'asistencia') return hdr + renderHojaAsistencia(curso);
        if (route.tab === 'notas') return hdr + renderHojaNotas(curso);
        if (route.tab === 'centralizador') return hdr + renderHojaCentralizador(curso);
        return hdr + renderHojaAgente(curso);
    }

    function renderHojaNomina(curso) {
        const ests = sortedEstudiantes(curso);
        return `
        <section class="banner-institucional">
            <div><h3>${esc(state.config.unidad_educativa)}</h3><p><strong>Docente:</strong> ${esc(state.config.nombre_docente)} (${esc(state.config.especialidad)}) &bull; <strong>Distrito:</strong> ${esc(state.config.distrito_educativo)} &bull; <strong>Director(a):</strong> ${esc(state.config.director)}</p></div>
            <button type="button" class="btn btn-success btn-sm" id="btnOpenAddEst">+ Registrar Estudiante</button>
        </section>
        <section class="card">
            <div class="card-header"><h2 class="card-title">Nómina de Estudiantes — Orden Alfabético por Apellido (${ests.length})</h2></div>
            <div class="card-body" style="padding:0;">
                <div class="table-responsive-sheet" style="border:none;">
                    <table class="sheet-table">
                        <thead><tr><th class="text-center">N°</th><th>Apellidos</th><th>Nombres</th><th>RUDE</th><th class="text-center">Gén.</th><th>Tel. Tutor</th><th>Dirección</th><th class="text-right">Acciones</th></tr></thead>
                        <tbody>
                            ${ests.map((e, idx) => `
                                <tr>
                                    <td class="text-center"><strong>${idx + 1}</strong></td>
                                    <td><strong>${esc(e.apellidos)}</strong></td>
                                    <td>${esc(e.nombres)}</td>
                                    <td><code>${esc(e.codigo_rude || '—')}</code></td>
                                    <td class="text-center">${esc(e.genero || '—')}</td>
                                    <td>${esc(e.telefono || '—')}</td>
                                    <td style="font-size:0.78rem; color:var(--text-muted);">${esc(e.direccion || '—')}</td>
                                    <td class="text-right">
                                        <div style="display:inline-flex; gap:0.3rem;">
                                            <button type="button" class="btn btn-outline btn-sm" data-edit-est="${e.id}">Editar</button>
                                            <button type="button" class="btn btn-danger-outline" data-del-est="${e.id}">Eliminar</button>
                                        </div>
                                    </td>
                                </tr>`).join('') || '<tr><td colspan="8" class="text-center" style="padding:1.5rem;">Sin estudiantes registrados.</td></tr>'}
                        </tbody>
                    </table>
                </div>
            </div>
        </section>`;
    }

    function renderHojaAsistencia(curso) {
        const ests = sortedEstudiantes(curso);
        const diasMes = new Date(route.anio, route.mes, 0).getDate();
        const prefix = `${route.anio}-${String(route.mes).padStart(2, '0')}`;
        const dias = [];
        const dow = ['Do', 'Lu', 'Ma', 'Mi', 'Ju', 'Vi', 'Sá'];
        for (let d = 1; d <= diasMes; d++) {
            const dt = new Date(route.anio, route.mes - 1, d);
            dias.push({ d, fecha: `${prefix}-${String(d).padStart(2, '0')}`, sem: dow[dt.getDay()], wk: dt.getDay() === 0 || dt.getDay() === 6 });
        }

        return `
        <section class="card no-print">
            <div class="card-header">
                <h2 class="card-title">Asistencia Mensual: ${MESES[route.mes - 1]} ${route.anio}</h2>
                <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">⬇ Imprimir / PDF (Carta)</button>
            </div>
            <div class="card-body" style="display:flex; flex-wrap:wrap; gap:0.85rem; align-items:end;">
                <div><label style="font-size:0.78rem; font-weight:600;">Mes</label><select id="selMesAsist" class="form-control">${MESES.map((m, i) => `<option value="${i + 1}" ${route.mes === i + 1 ? 'selected' : ''}>${m}</option>`).join('')}</select></div>
                <div><label style="font-size:0.78rem; font-weight:600;">Año</label><input id="inpAnioAsist" type="number" class="form-control" value="${route.anio}" style="width:90px;"></div>
                <button type="button" class="btn btn-accent" id="btnCambiarMesAsist">Cargar Mes</button>
                <div style="margin-left:auto; display:flex; gap:0.5rem; align-items:end;">
                    <div><label style="font-size:0.78rem; font-weight:600;">Toma rápida fecha</label><input id="fechaRapidaAsist" type="date" class="form-control" value="${prefix}-01"></div>
                    <button type="button" class="btn btn-success" id="btnTodosPresentes">Todos Presentes</button>
                </div>
            </div>
        </section>
        <section class="card">
            <div class="card-body">
                <div class="table-responsive-sheet">
                    <table class="sheet-table">
                        <thead>
                            <tr>
                                <th class="sticky-col-1 text-center">N°</th>
                                <th class="sticky-col-2">Estudiante</th>
                                ${dias.map((x) => `<th class="text-center ${x.wk ? 'weekend-col' : ''}" style="min-width:48px;"><div>${x.d}</div><div style="font-size:0.65rem; opacity:0.8;">${x.sem}</div></th>`).join('')}
                                <th class="text-center" style="background:var(--green-600);">P</th>
                                <th class="text-center" style="background:#991B1B;">F</th>
                                <th class="text-center" style="background:var(--amber-700);">A</th>
                                <th class="text-center" style="background:var(--blue-500);">L</th>
                                <th class="text-center" style="background:var(--navy-800);">%</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${ests.map((est, idx) => {
                                const res = calcAsistenciaEstudiante(curso, est.id, prefix);
                                const reg = curso.asistencias[est.id] || {};
                                return `<tr>
                                    <td class="sticky-col-1 text-center"><strong>${idx + 1}</strong></td>
                                    <td class="sticky-col-2"><strong>${esc(est.apellidos)} ${esc(est.nombres)}</strong></td>
                                    ${dias.map((x) => {
                                        const v = reg[x.fecha] || '';
                                        return `<td class="text-center ${x.wk ? 'weekend-col' : ''}" style="padding:0.2rem;">
                                            <select class="att-select ${v ? 'att-' + v : ''}" data-asist-est="${est.id}" data-asist-fecha="${x.fecha}">
                                                <option value="">—</option>
                                                <option value="presente" ${v === 'presente' ? 'selected' : ''}>P</option>
                                                <option value="falta" ${v === 'falta' ? 'selected' : ''}>F</option>
                                                <option value="atraso" ${v === 'atraso' ? 'selected' : ''}>A</option>
                                                <option value="licencia" ${v === 'licencia' ? 'selected' : ''}>L</option>
                                            </select>
                                        </td>`;
                                    }).join('')}
                                    <td class="text-center"><strong>${res.p}</strong></td>
                                    <td class="text-center" style="color:var(--red-700); font-weight:700;">${res.f}</td>
                                    <td class="text-center" style="color:var(--amber-700); font-weight:700;">${res.a}</td>
                                    <td class="text-center" style="color:var(--blue-600); font-weight:700;">${res.l}</td>
                                    <td class="text-center"><span class="badge ${res.riesgo ? 'badge-danger' : 'badge-success'}">${res.pct.toFixed(0)}%</span></td>
                                </tr>`;
                            }).join('')}
                        </tbody>
                    </table>
                </div>
            </div>
        </section>`;
    }

    function renderHojaNotas(curso) {
        const trim = curso.trimestres.find((t) => t.id === route.trimId) || curso.trimestres[0];
        route.trimId = trim.id;
        const evals = curso.actividades.filter((a) => a.trimestreId === trim.id);
        const evSer = evals.filter((a) => a.criterio === 'ser');
        const evSab = evals.filter((a) => a.criterio === 'saber');
        const evHac = evals.filter((a) => a.criterio === 'hacer');
        const evAut = evals.filter((a) => a.criterio === 'autoevaluacion');
        const ests = sortedEstudiantes(curso);

        return `
        <section class="card no-print">
            <div class="card-header">
                <div><h2 class="card-title">Registro de Calificaciones — ${esc(state.config.especialidad)}</h2><div style="font-size:0.78rem; color:var(--text-muted);">Solo números enteros (sin decimales ni 0) &bull; Límites: Ser (1–10), Saber (1–45), Hacer (1–40), Autoevaluación (1–5).</div></div>
                <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">⬇ Imprimir / PDF (Carta)</button>
            </div>
            <div class="card-body">
                <div class="trim-switcher" style="margin-bottom:1rem;">
                    ${curso.trimestres.map((t) => `<a href="#" class="trim-pill ${t.id === trim.id ? 'active' : ''}" data-select-trim="${t.id}">Registro ${esc(t.nombre)}</a>`).join('')}
                </div>
                <form id="formAddActividad" class="form-grid" style="align-items:end;">
                    <div class="form-group" style="margin:0;"><label>Nombre de Actividad *</label><input id="actTitulo" type="text" class="form-control" placeholder="ej. EXAMEN PARCIAL" required></div>
                    <div class="form-group" style="margin:0;"><label>Criterio</label><select id="actCriterio" class="form-control">${Object.entries(CRITERIO_LABELS).map(([k, v]) => `<option value="${k}">${v}</option>`).join('')}</select></div>
                    <div class="form-group" style="margin:0;"><label>Puntaje Máx.</label><input id="actMax" type="number" step="1" min="1" max="10" class="form-control" value="10" required></div>
                    <div><button type="submit" class="btn btn-accent btn-block">+ Añadir Actividad</button></div>
                </form>
            </div>
        </section>
        <section class="card">
            <div class="card-body">
                <div class="table-responsive-sheet">
                    <table class="excel-sheet-table">
                        <thead>
                            <tr>
                                <th rowspan="3" class="sticky-col-1 text-center excel-bg-white">N°</th>
                                <th rowspan="3" class="sticky-col-2 text-center excel-bg-white">APELLIDOS Y NOMBRES</th>
                                <th colspan="${evSer.length + evSab.length + evHac.length + 4}" class="text-center excel-bg-gold">EVALUACION DEL MAESTRO (95 PUNTOS)</th>
                                <th colspan="${evAut.length + 1}" class="text-center excel-bg-green">AUTOEVALUACIÓN (5)</th>
                                <th rowspan="3" class="text-center excel-bg-blue"><div class="excel-rot-wrap"><span class="excel-rot-text">PROMEDIO TOTAL</span></div></th>
                                <th rowspan="3" class="text-center excel-bg-gold"><div class="excel-rot-wrap"><span class="excel-rot-text">ESTADO</span></div></th>
                            </tr>
                            <tr>
                                <th colspan="${evSer.length + 1}" class="text-center excel-bg-blue">SER (10)</th>
                                <th colspan="${evSab.length + 1}" class="text-center excel-bg-blue">SABER (45)</th>
                                <th colspan="${evHac.length + 1}" class="text-center excel-bg-blue">HACER (40)</th>
                                <th rowspan="2" class="text-center excel-bg-gold"><div class="excel-rot-wrap"><span class="excel-rot-text">TOTAL</span></div></th>
                                ${evAut.map((e) => `<th rowspan="2" class="text-center excel-bg-white"><div class="excel-rot-wrap"><span class="excel-rot-text">${esc(e.titulo.toUpperCase())}</span><span style="font-size:0.6rem;color:#64748B;">1–${e.max}</span></div></th>`).join('')}
                                <th rowspan="2" class="text-center excel-bg-green"><div class="excel-rot-wrap"><span class="excel-rot-text">PROMEDIO</span></div></th>
                            </tr>
                            <tr>
                                ${evSer.map((e) => `<th class="text-center excel-bg-white"><div class="excel-rot-wrap"><span class="excel-rot-text">${esc(e.titulo.toUpperCase())}</span><span style="font-size:0.6rem;color:#64748B;">1–${e.max}</span></div></th>`).join('')}
                                <th class="text-center excel-bg-blue"><div class="excel-rot-wrap"><span class="excel-rot-text">PROMEDIO</span></div></th>
                                ${evSab.map((e) => `<th class="text-center excel-bg-white"><div class="excel-rot-wrap"><span class="excel-rot-text">${esc(e.titulo.toUpperCase())}</span><span style="font-size:0.6rem;color:#64748B;">1–${e.max}</span></div></th>`).join('')}
                                <th class="text-center excel-bg-blue"><div class="excel-rot-wrap"><span class="excel-rot-text">PROMEDIO</span></div></th>
                                ${evHac.map((e) => `<th class="text-center excel-bg-white"><div class="excel-rot-wrap"><span class="excel-rot-text">${esc(e.titulo.toUpperCase())}</span><span style="font-size:0.6rem;color:#64748B;">1–${e.max}</span></div></th>`).join('')}
                                <th class="text-center excel-bg-blue"><div class="excel-rot-wrap"><span class="excel-rot-text">PROMEDIO</span></div></th>
                            </tr>
                        </thead>
                        <tbody>
                            ${ests.map((est, idx) => {
                                const c = calcTrimestreEstudiante(curso, est.id, trim.id);
                                const estN = curso.notas[est.id] || {};
                                const inpCell = (ev) => `<td class="text-center"><input type="number" step="1" min="1" max="${ev.max}" class="excel-grade-input" data-nota-est="${est.id}" data-nota-ev="${ev.id}" data-nota-max="${ev.max}" value="${estN[ev.id] ?? ''}"></td>`;
                                return `<tr>
                                    <td class="sticky-col-1 text-center"><strong>${idx + 1}</strong></td>
                                    <td class="sticky-col-2"><strong>${esc(est.apellidos.toUpperCase())} ${esc(est.nombres.toUpperCase())}</strong></td>
                                    ${evSer.map(inpCell).join('')}<td class="text-center excel-bg-gray">${c.dimensiones.ser ?? '—'}</td>
                                    ${evSab.map(inpCell).join('')}<td class="text-center excel-bg-gray">${c.dimensiones.saber ?? '—'}</td>
                                    ${evHac.map(inpCell).join('')}<td class="text-center excel-bg-gray">${c.dimensiones.hacer ?? '—'}</td>
                                    <td class="text-center excel-bg-gold">${c.evaluacion_maestro ?? '—'}</td>
                                    ${evAut.map(inpCell).join('')}<td class="text-center excel-bg-green">${c.autoevaluacion ?? '—'}</td>
                                    <td class="text-center excel-bg-blue"><strong>${c.total ?? '—'}</strong></td>
                                    <td class="text-center"><strong style="font-size:0.74rem; color:${c.aprobado === null ? '#64748B' : (c.aprobado ? '#0F5132' : '#B91C1C')};">${c.aprobado === null ? 'SIN NOTAS' : (c.aprobado ? 'APROBADO' : 'REPROBADO')}</strong></td>
                                </tr>`;
                            }).join('')}
                        </tbody>
                    </table>
                </div>
                ${evals.length > 0 ? `<div style="margin-top:0.85rem; display:flex; flex-wrap:wrap; gap:0.4rem;" class="no-print"><span style="font-size:0.75rem; color:var(--text-muted); font-weight:600;">Quitar actividad:</span>${evals.map((e) => `<button type="button" class="btn btn-danger-outline" data-del-act="${e.id}">&times; ${esc(e.titulo)}</button>`).join('')}</div>` : ''}
            </div>
        </section>`;
    }

    function renderHojaCentralizador(curso) {
        const cent = calcCentralizadorCurso(curso);
        return `
        <section class="card" style="border-left:5px solid var(--navy-900);">
            <div class="card-body" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
                <div>
                    <div style="font-weight:800; font-size:1.05rem; color:var(--navy-900);">${esc(state.config.unidad_educativa)}</div>
                    <div style="font-size:0.82rem; color:var(--text-muted);"><strong>Distrito:</strong> ${esc(state.config.distrito_educativo)} &bull; <strong>Director(a):</strong> ${esc(state.config.director)} &bull; <strong>Docente:</strong> ${esc(state.config.nombre_docente)} (${esc(state.config.especialidad)})</div>
                    <div style="font-size:0.82rem; color:var(--navy-700); font-weight:600;">Curso: ${esc(curso.nombre)} "${esc(curso.paralelo)}" &bull; Gestión ${curso.gestion}</div>
                </div>
                <button type="button" class="btn btn-primary no-print" onclick="window.print()">⬇ Imprimir / PDF (Carta)</button>
            </div>
        </section>
        <section class="card">
            <div class="card-header"><h2 class="card-title">Centralizador Anual por Trimestres</h2></div>
            <div class="card-body">
                <div class="table-responsive-sheet">
                    <table class="excel-sheet-table">
                        <thead>
                            <tr>
                                <th rowspan="2" class="sticky-col-1 text-center excel-bg-white">N°</th>
                                <th rowspan="2" class="sticky-col-2 text-center excel-bg-white">APELLIDOS Y NOMBRES</th>
                                ${curso.trimestres.map((t, i) => `<th colspan="4" class="text-center ${['excel-bg-green', 'excel-bg-blue', 'excel-bg-yellow'][i % 3]}">${esc(t.nombre.toUpperCase())}</th>`).join('')}
                                <th colspan="2" class="text-center excel-bg-gold">ANUAL</th>
                                <th rowspan="2" class="text-center excel-bg-gold"><div class="excel-rot-wrap"><span class="excel-rot-text">ESTADO</span></div></th>
                            </tr>
                            <tr>
                                ${curso.trimestres.map((_, i) => {
                                    const bg = ['excel-bg-green', 'excel-bg-blue', 'excel-bg-yellow'][i % 3];
                                    return `<th class="text-center excel-bg-gray"><div class="excel-rot-wrap"><span class="excel-rot-text">EVALUACION MAESTRO</span></div></th><th class="text-center excel-bg-gray"><div class="excel-rot-wrap"><span class="excel-rot-text">AUTOEVALUACION</span></div></th><th class="text-center ${bg}"><div class="excel-rot-wrap"><span class="excel-rot-text">PROMEDIO TRIMESTRAL</span></div></th><th class="text-center ${bg}"><div class="excel-rot-wrap"><span class="excel-rot-text">VALORACION CUALITATIVA</span></div></th>`;
                                }).join('')}
                                <th class="text-center excel-bg-green"><div class="excel-rot-wrap"><span class="excel-rot-text">PROMEDIO TOTAL</span></div></th>
                                <th class="text-center excel-bg-blue"><div class="excel-rot-wrap"><span class="excel-rot-text">VALORACION CUALITATIVA</span></div></th>
                            </tr>
                        </thead>
                        <tbody>
                            ${cent.filas.map((f, idx) => `
                                <tr>
                                    <td class="sticky-col-1 text-center"><strong>${idx + 1}</strong></td>
                                    <td class="sticky-col-2"><strong>${esc(f.est.apellidos.toUpperCase())} ${esc(f.est.nombres.toUpperCase())}</strong></td>
                                    ${curso.trimestres.map((t, i) => {
                                        const bg = ['excel-bg-green', 'excel-bg-blue', 'excel-bg-yellow'][i % 3];
                                        const d = f.trims[t.id];
                                        return `<td class="text-center">${d.evaluacion_maestro ?? ''}</td><td class="text-center" style="color:#B91C1C; font-weight:600;">${d.autoevaluacion ?? ''}</td><td class="text-center ${bg}"><strong>${d.total ?? ''}</strong></td><td class="text-center ${bg}"><strong>${d.cualitativa}</strong></td>`;
                                    }).join('')}
                                    <td class="text-center excel-bg-green"><strong>${f.anual ?? ''}</strong></td>
                                    <td class="text-center excel-bg-blue"><strong>${f.cualitativa}</strong></td>
                                    <td class="text-center"><strong style="font-size:0.74rem; color:${f.estado === 'APROBADO' ? '#0F5132' : (f.estado === 'REPROBADO' ? '#B91C1C' : '#64748B')};">${f.estado}</strong></td>
                                </tr>`).join('')}
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
        <div class="grid-2">
            <section class="card"><div class="card-header"><h3 class="card-title">Cuadro de Honor — Top 5</h3></div><div class="card-body" style="padding:0;"><table class="sheet-table"><thead><tr><th class="text-center">#</th><th>Estudiante</th><th class="text-center">Promedio</th></tr></thead><tbody>${cent.top5.map((t, i) => `<tr><td class="text-center"><strong>#${i + 1}</strong></td><td><strong>${esc(t.est.apellidos)} ${esc(t.est.nombres)}</strong></td><td class="text-center"><strong style="color:var(--green-700);">${t.anual}</strong></td></tr>`).join('') || '<tr><td colspan="3" class="text-center">Sin notas aún.</td></tr>'}</tbody></table></div></section>
            <section class="card"><div class="card-header"><h3 class="card-title">Alertas Tempranas (${cent.alertas.length})</h3></div><div class="card-body">${cent.alertas.map((a) => `<div style="border-left:4px solid ${a.critico ? 'var(--red-700)' : 'var(--amber-700)'}; background:#F8FAFC; padding:0.6rem 0.8rem; margin-bottom:0.5rem;"><strong>${esc(a.nombre)}</strong><ul style="margin:0.2rem 0 0 1rem; font-size:0.78rem;">${a.motivos.map((m) => `<li>${esc(m)}</li>`).join('')}</ul></div>`).join('') || '<p style="color:var(--green-700); font-weight:600; margin:0;">Sin alertas activas.</p>'}</div></section>
        </div>`;
    }

    function renderHojaAgente(curso) {
        return renderPlanificadorCore(curso);
    }

    function renderPlanificadorWorkspace() {
        return `
        <div class="sisep-top-row no-print">
            <div class="sisep-page-heading"><h1>🤖 Agente Planificador Curricular (PDC)</h1><span class="subtitle">Resolución 01/2026 &bull; Exportación Word (.docx) Carta</span></div>
            <button type="button" class="btn btn-primary" data-open-modal="modalAgentePlanificador">+ Nueva Planificación (PDC)</button>
        </div>` + renderPlanificadorCore(null);
    }

    function renderPlanificadorCore() {
        const sel = state.planificaciones.find((p) => p.id === route.planId) || state.planificaciones[0] || null;
        return `
        <section class="banner-institucional">
            <div><h3>Agente Planificador Curricular (PDC)</h3><p>Genera Planificaciones de Desarrollo Curricular (Resolución 01/2026) pidiendo contenidos, especialidad, fecha y año de escolaridad, y descárgalas en Word (<code>.docx</code>).</p></div>
            <button type="button" class="btn btn-primary" data-open-modal="modalAgentePlanificador">+ Crear Planificación (PDC)</button>
        </section>
        <div class="grid-2" style="grid-template-columns:1fr 2fr;">
            <section class="card">
                <div class="card-header"><h2 class="card-title">Mis Planificaciones (${state.planificaciones.length})</h2></div>
                <div class="card-body">
                    ${state.planificaciones.map((p) => `
                        <div style="border:1px solid ${sel?.id === p.id ? 'var(--navy-700)' : 'var(--border)'}; padding:0.7rem; border-radius:8px; margin-bottom:0.65rem;">
                            <div style="display:flex; justify-content:space-between;"><strong>PDC Nº ${esc(p.numero_pdc)}</strong><span class="badge badge-info">${esc(p.datos_referenciales.anio_escolaridad)}</span></div>
                            <div style="font-size:0.78rem; color:var(--text-muted); margin:0.2rem 0;">${esc(p.datos_referenciales.area)} &bull; ${esc(p.datos_referenciales.fecha)}</div>
                            <div style="display:flex; gap:0.35rem; margin-top:0.5rem;">
                                <button type="button" class="btn btn-outline btn-sm" data-ver-pdc="${p.id}">Ver</button>
                                <button type="button" class="btn btn-primary btn-sm" data-dl-pdc="${p.id}">⬇ Word (.docx)</button>
                            </div>
                        </div>`).join('') || '<p style="color:var(--text-muted); font-size:0.84rem;">Aún no generaste ninguna planificación. Haz clic en <strong>+ Crear Planificación (PDC)</strong>.</p>'}
                </div>
            </section>
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">${sel ? `PLAN DE DESARROLLO CURRICULAR Nº ${esc(sel.numero_pdc)}` : 'Vista Previa del PDC'}</h2>
                    ${sel ? `<button type="button" class="btn btn-success btn-sm" data-dl-pdc="${sel.id}">⬇ Descargar Word (.docx)</button>` : ''}
                </div>
                <div class="card-body">
                    ${sel ? (() => {
                        const r = sel.datos_referenciales, f = sel.filas[0];
                        return `
                        <table class="sheet-table" style="margin-bottom:1rem;"><tbody>
                            <tr><th style="width:190px; background:#F1F5F9; color:#0F172A;">Distrito educativo</th><td>${esc(r.distrito_educativo)}</td></tr>
                            <tr><th style="background:#F1F5F9; color:#0F172A;">Unidad educativa</th><td>${esc(r.unidad_educativa)}</td></tr>
                            <tr><th style="background:#F1F5F9; color:#0F172A;">Año de escolaridad</th><td>${esc(r.anio_escolaridad)}</td></tr>
                            <tr><th style="background:#F1F5F9; color:#0F172A;">Maestra/o</th><td>${esc(r.maestra_o)}</td></tr>
                            <tr><th style="background:#F1F5F9; color:#0F172A;">Área / Especialidad</th><td>${esc(r.area)}</td></tr>
                            <tr><th style="background:#F1F5F9; color:#0F172A;">Trimestre / Fecha</th><td>${esc(r.trimestre)} &bull; ${esc(r.fecha)}</td></tr>
                        </tbody></table>
                        <p style="font-size:0.84rem; background:#F8FAFC; padding:0.7rem; border-radius:6px; border:1px solid var(--border);"><strong>Objetivo holístico de nivel:</strong> ${esc(sel.objetivo_holistico)}</p>
                        <div class="table-responsive-sheet"><table class="sheet-table"><thead><tr><th style="background:#D9E2F3; color:#0F172A;">Objetivo de aprendizaje</th><th style="background:#D9E2F3; color:#0F172A;">Contenidos</th><th style="background:#D9E2F3; color:#0F172A;">Momentos (8 periodos)</th><th style="background:#D9E2F3; color:#0F172A;">Recursos</th><th style="background:#D9E2F3; color:#0F172A;">Criterios</th></tr></thead><tbody><tr>
                            <td>${esc(f.objetivo_aprendizaje)}</td>
                            <td><ul style="margin:0; padding-left:1rem;">${f.contenidos.map((c) => `<li>${esc(c)}</li>`).join('')}</ul></td>
                            <td>${['practica', 'teoria', 'valoracion', 'produccion'].map((k) => `<div style="margin-bottom:0.4rem;"><strong>${k.toUpperCase()} (${f.momentos[k].periodos}):</strong> ${esc(f.momentos[k].texto)}</div>`).join('')}</td>
                            <td><ul style="margin:0; padding-left:1rem;">${f.recursos.map((x) => `<li>${esc(x)}</li>`).join('')}</ul></td>
                            <td><div><strong>SER:</strong> ${esc(f.criterios.ser)}</div><div><strong>SABER:</strong> ${esc(f.criterios.saber)}</div><div><strong>HACER:</strong> ${esc(f.criterios.hacer)}</div></td>
                        </tr></tbody></table></div>`;
                    })() : '<p style="text-align:center; color:var(--text-muted); padding:2rem;">Haz clic en <strong>+ Crear Planificación (PDC)</strong> para generar tu primer documento.</p>'}
                </div>
            </section>
        </div>`;
    }

    function bindLoginEvents() {
        document.getElementById('togglePassBtn')?.addEventListener('click', () => {
            const p = document.getElementById('passInput');
            p.type = p.type === 'password' ? 'text' : 'password';
        });
        document.getElementById('loginHelpToggle')?.addEventListener('click', () => {
            document.getElementById('loginDemoDrawer')?.classList.toggle('open');
        });
        document.querySelectorAll('[data-fill]').forEach((b) => {
            b.addEventListener('click', () => {
                document.getElementById('loginInput').value = b.getAttribute('data-fill');
                document.getElementById('passInput').value = 'password';
            });
        });
        document.getElementById('loginForm')?.addEventListener('submit', (e) => {
            e.preventDefault();
            const l = document.getElementById('loginInput').value.trim().toLowerCase();
            const p = document.getElementById('passInput').value;
            const validUsers = ['docente@colegio.edu', 'docente', 'director@colegio.edu', 'director'];
            if (validUsers.includes(l) && p === 'password') {
                state.user = { login: l };
                saveState(state);
                route.page = 'dashboard';
                flashMsg = `¡Bienvenido(a) ${state.config.nombre_docente}!`;
                render();
            } else {
                document.getElementById('loginErrorBox').innerHTML = '<div class="alert-flash error" style="margin-bottom:1rem;">Credenciales incorrectas. Usa docente@colegio.edu / password</div>';
            }
        });
    }

    function bindAppEvents() {
        const sidebar = document.getElementById('appSidebar');
        const backdrop = document.getElementById('sidebarBackdrop');
        document.getElementById('sidebarToggle')?.addEventListener('click', () => { sidebar?.classList.toggle('open'); backdrop?.classList.toggle('open'); });
        backdrop?.addEventListener('click', () => { sidebar?.classList.remove('open'); backdrop?.classList.remove('open'); });

        document.getElementById('closeFlashBtn')?.addEventListener('click', () => { flashMsg = null; render(); });
        document.getElementById('logoutBtn')?.addEventListener('click', () => { state.user = null; saveState(state); render(); });
        document.getElementById('sidebarLogoutBtn')?.addEventListener('click', () => { state.user = null; saveState(state); render(); });

        document.querySelectorAll('[data-open-modal]').forEach((b) => b.addEventListener('click', () => openModal(b.getAttribute('data-open-modal'))));
        document.querySelectorAll('[data-nav]').forEach((a) => a.addEventListener('click', (e) => { e.preventDefault(); flashMsg = null; route.page = a.getAttribute('data-nav'); render(); }));
        document.querySelectorAll('[data-nav-curso]').forEach((a) => a.addEventListener('click', (e) => {
            e.preventDefault(); flashMsg = null;
            route.page = 'curso'; route.cursoId = Number(a.getAttribute('data-nav-curso')); route.tab = a.getAttribute('data-tab') || 'nomina'; route.trimId = null;
            render();
        }));
        document.querySelectorAll('[data-delete-curso]').forEach((b) => b.addEventListener('click', () => {
            const id = Number(b.getAttribute('data-delete-curso'));
            if (!confirm('¿Seguro que deseas eliminar este curso y todos sus registros?')) return;
            state.cursos = state.cursos.filter((c) => c.id !== id);
            saveState(state);
            flashMsg = 'Curso eliminado correctamente.';
            render();
        }));

        const curso = state.cursos.find((c) => c.id === route.cursoId);
        if (curso) {
            document.getElementById('btnOpenAddEst')?.addEventListener('click', () => {
                document.getElementById('tituloModalEst').textContent = `+ Registrar Estudiante en ${curso.nombre} "${curso.paralelo}"`;
                document.getElementById('m_est_id').value = '';
                document.getElementById('formModalEstudiante').reset();
                openModal('modalEstudiante');
            });
            document.querySelectorAll('[data-edit-est]').forEach((b) => b.addEventListener('click', () => {
                const est = curso.estudiantes.find((x) => x.id === Number(b.getAttribute('data-edit-est')));
                if (!est) return;
                document.getElementById('tituloModalEst').textContent = '✎ Editar Estudiante';
                document.getElementById('m_est_id').value = est.id;
                document.getElementById('m_est_apellidos').value = est.apellidos;
                document.getElementById('m_est_nombres').value = est.nombres;
                document.getElementById('m_est_rude').value = est.codigo_rude || '';
                document.getElementById('m_est_genero').value = est.genero || '';
                document.getElementById('m_est_tel').value = est.telefono || '';
                document.getElementById('m_est_dir').value = est.direccion || '';
                openModal('modalEstudiante');
            }));
            document.querySelectorAll('[data-del-est]').forEach((b) => b.addEventListener('click', () => {
                if (!confirm('¿Eliminar este estudiante del curso?')) return;
                const eid = Number(b.getAttribute('data-del-est'));
                curso.estudiantes = curso.estudiantes.filter((x) => x.id !== eid);
                saveState(state);
                flashMsg = 'Estudiante eliminado y lista reordenada.';
                render();
            }));

            document.getElementById('btnCambiarMesAsist')?.addEventListener('click', () => {
                route.mes = Number(document.getElementById('selMesAsist').value);
                route.anio = Number(document.getElementById('inpAnioAsist').value);
                render();
            });
            document.getElementById('btnTodosPresentes')?.addEventListener('click', () => {
                const f = document.getElementById('fechaRapidaAsist').value;
                if (!f) return;
                curso.estudiantes.forEach((e) => {
                    if (!curso.asistencias[e.id]) curso.asistencias[e.id] = {};
                    curso.asistencias[e.id][f] = 'presente';
                });
                saveState(state);
                flashMsg = `Asistencia actualizada para ${f} sin duplicados.`;
                render();
            });
            document.querySelectorAll('[data-asist-est]').forEach((sel) => sel.addEventListener('change', () => {
                const eid = Number(sel.getAttribute('data-asist-est'));
                const f = sel.getAttribute('data-asist-fecha');
                if (!curso.asistencias[eid]) curso.asistencias[eid] = {};
                if (sel.value === '') delete curso.asistencias[eid][f];
                else curso.asistencias[eid][f] = sel.value;
                saveState(state);
                render();
            }));

            document.querySelectorAll('[data-select-trim]').forEach((a) => a.addEventListener('click', (e) => {
                e.preventDefault();
                route.trimId = a.getAttribute('data-select-trim');
                render();
            }));
            const actCrit = document.getElementById('actCriterio');
            const actMax = document.getElementById('actMax');
            actCrit?.addEventListener('change', () => { const cap = CRITERIO_CAPS[actCrit.value]; actMax.max = cap; actMax.value = cap; });
            document.getElementById('formAddActividad')?.addEventListener('submit', (e) => {
                e.preventDefault();
                const crit = actCrit.value;
                const cap = CRITERIO_CAPS[crit];
                const max = Math.min(cap, Math.max(1, parseInt(actMax.value || cap, 10)));
                curso.actividades.push({ id: `ev-${uid()}`, trimestreId: route.trimId, titulo: document.getElementById('actTitulo').value.trim(), criterio: crit, max });
                saveState(state);
                flashMsg = 'Actividad agregada correctamente.';
                render();
            });
            document.querySelectorAll('[data-del-act]').forEach((b) => b.addEventListener('click', () => {
                if (!confirm('¿Eliminar esta actividad?')) return;
                const aid = b.getAttribute('data-del-act');
                curso.actividades = curso.actividades.filter((x) => x.id !== aid);
                saveState(state);
                render();
            }));
            document.querySelectorAll('[data-nota-est]').forEach((inp) => inp.addEventListener('change', () => {
                const raw = inp.value.trim();
                const max = Number(inp.getAttribute('data-nota-max'));
                const eid = Number(inp.getAttribute('data-nota-est'));
                const evid = inp.getAttribute('data-nota-ev');
                if (raw === '') {
                    if (curso.notas[eid]) delete curso.notas[eid][evid];
                    saveState(state);
                    render();
                    return;
                }
                if (!/^\d+$/.test(raw) || Number(raw) < 1 || Number(raw) > max) {
                    alert(`Solo se aceptan números enteros entre 1 y ${max} (no se permite 0 ni decimales).`);
                    inp.value = curso.notas[eid]?.[evid] ?? '';
                    return;
                }
                if (!curso.notas[eid]) curso.notas[eid] = {};
                curso.notas[eid][evid] = Number(raw);
                saveState(state);
                render();
            }));
        }

        document.querySelectorAll('[data-ver-pdc]').forEach((b) => b.addEventListener('click', () => {
            route.planId = Number(b.getAttribute('data-ver-pdc'));
            render();
        }));
        document.querySelectorAll('[data-dl-pdc]').forEach((b) => b.addEventListener('click', () => {
            const p = state.planificaciones.find((x) => x.id === Number(b.getAttribute('data-dl-pdc')));
            if (p) generarDocxEnNavegador(p);
        }));
    }

    // Bind static global modal handlers ONCE (modales nunca cierran al hacer clic afuera)
    document.querySelectorAll('[data-close-modal]').forEach((b) => b.addEventListener('click', () => b.closest('.modal-backdrop')?.classList.remove('open')));

    document.getElementById('formDatosGenerales')?.addEventListener('submit', (e) => {
        e.preventDefault();
        state.config = {
            nombre_docente: document.getElementById('cfg_nombre_docente').value.trim(),
            especialidad: document.getElementById('cfg_especialidad').value.trim(),
            unidad_educativa: document.getElementById('cfg_unidad_educativa').value.trim(),
            distrito_educativo: document.getElementById('cfg_distrito').value.trim(),
            director: document.getElementById('cfg_director').value.trim(),
            gestion_actual: Number(document.getElementById('cfg_gestion').value),
        };
        saveState(state);
        closeAllModals();
        flashMsg = 'Datos generales actualizados en todo el sistema.';
        render();
    });

    document.getElementById('formNuevoCurso')?.addEventListener('submit', (e) => {
        e.preventDefault();
        const anioEsc = Number(document.getElementById('mc_anio').value);
        const par = document.getElementById('mc_paralelo').value;
        const ges = Number(document.getElementById('mc_gestion').value);
        const id = uid();
        const nuevo = {
            id,
            codigo: `${anioEsc}SEC-${par}-${ges}`,
            anio_escolaridad: anioEsc,
            nombre: ANIOS_LABEL[anioEsc],
            paralelo: par,
            nivel: 'Educación Secundaria Comunitaria Productiva',
            gestion: ges,
            turno: document.getElementById('mc_turno').value,
            nota_aprobacion: Number(document.getElementById('mc_aprob').value || 51),
            umbral_asistencia_minima: Number(document.getElementById('mc_asist').value || 80),
            estudiantes: [],
            trimestres: [
                { id: `${id}-t1`, codigo: 'T1', nombre: 'Primer Trimestre', orden: 1 },
                { id: `${id}-t2`, codigo: 'T2', nombre: 'Segundo Trimestre', orden: 2 },
                { id: `${id}-t3`, codigo: 'T3', nombre: 'Tercer Trimestre', orden: 3 },
            ],
            asistencias: {},
            actividades: [],
            notas: {},
        };
        state.cursos.push(nuevo);
        saveState(state);
        closeAllModals();
        route = { ...route, page: 'curso', cursoId: id, tab: 'nomina', trimId: null };
        flashMsg = `Curso ${nuevo.nombre} "${par}" creado correctamente.`;
        render();
    });

    document.getElementById('formModalEstudiante')?.addEventListener('submit', (e) => {
        e.preventDefault();
        const curso = state.cursos.find((c) => c.id === route.cursoId);
        if (!curso) return;
        const eid = document.getElementById('m_est_id').value;
        const payload = {
            apellidos: document.getElementById('m_est_apellidos').value.trim(),
            nombres: document.getElementById('m_est_nombres').value.trim(),
            codigo_rude: document.getElementById('m_est_rude').value.trim(),
            genero: document.getElementById('m_est_genero').value,
            telefono: document.getElementById('m_est_tel').value.trim(),
            direccion: document.getElementById('m_est_dir').value.trim(),
        };
        if (eid) {
            const idx = curso.estudiantes.findIndex((x) => x.id === Number(eid));
            if (idx >= 0) curso.estudiantes[idx] = { ...curso.estudiantes[idx], ...payload };
            flashMsg = 'Estudiante actualizado y reordenado alfabéticamente.';
        } else {
            curso.estudiantes.push({ id: uid(), ...payload });
            flashMsg = 'Estudiante registrado y ordenado alfabéticamente.';
        }
        saveState(state);
        closeAllModals();
        render();
    });

    document.getElementById('formAgentePlanificador')?.addEventListener('submit', (e) => {
        e.preventDefault();
        const esp = document.getElementById('pdc_especialidad').value.trim();
        const anio = document.getElementById('pdc_anio').value;
        const fecha = document.getElementById('pdc_fecha').value.trim();
        const trim = document.getElementById('pdc_trimestre').value;
        const num = document.getElementById('pdc_numero').value.trim() || '1';
        const conts = document.getElementById('pdc_contenidos').value.split(/[\r\n,;]+/).map((s) => s.trim()).filter(Boolean);
        const lista = conts.join(', ');

        const pdc = {
            id: uid(),
            numero_pdc: num,
            datos_referenciales: {
                distrito_educativo: state.config.distrito_educativo,
                unidad_educativa: state.config.unidad_educativa,
                anio_escolaridad: anio,
                nivel: 'Educación Secundaria Comunitaria Productiva',
                maestra_o: state.config.nombre_docente,
                area: esp,
                trimestre: trim,
                fecha,
            },
            objetivo_holistico: `Fortalecemos valores de respeto y responsabilidad (SER), mediante el análisis comprensivo de ${lista} en el área de ${esp} para ${anio} (SABER), desarrollando actividades prácticas y comunicativas contextualizadas (HACER), para aportar críticamente al Vivir Bien en la comunidad (DECIDIR).`,
            filas: [{
                objetivo_aprendizaje: `Comprende y aplica ${lista} en actividades prácticas y situaciones del entorno educativo de ${esp}.`,
                contenidos: conts,
                momentos: {
                    practica: { periodos: '2 periodos', texto: `Indagación situacional y práctica guiada sobre ${lista} partiendo de experiencias reales.` },
                    teoria: { periodos: '2 periodos', texto: `Sistematización conceptual y análisis de estructuras y principios de ${lista}.` },
                    valoracion: { periodos: '2 periodos', texto: `Reflexión crítica y participativa sobre la utilidad e importancia de ${lista}.` },
                    produccion: { periodos: '2 periodos', texto: `Elaboración de productos prácticos y socialización integrando ${lista}.` },
                },
                recursos: ['Texto guía y cuaderno del área', 'Fichas prácticas e impresos', 'Pizarra y marcadores', 'Material audiovisual de apoyo'],
                criterios: {
                    ser: 'Demuestra respeto, puntualidad y responsabilidad en las actividades.',
                    saber: `Comprende con claridad los contenidos de ${lista}.`,
                    hacer: `Aplica ${lista} en ejercicios y productos prácticos.`,
                },
            }],
        };

        state.planificaciones.unshift(pdc);
        route.planId = pdc.id;
        if (route.page !== 'planificador' && !(route.page === 'curso' && route.tab === 'agentes')) {
            route.page = 'planificador';
        }
        saveState(state);
        closeAllModals();
        flashMsg = `PDC Nº ${num} generado. Ya puedes descargarlo en Word (.docx).`;
        render();
    });

    render();
})();
