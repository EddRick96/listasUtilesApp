document.addEventListener('DOMContentLoaded', () => {

    // =======================================================
    // 1. PROCESAMIENTO Y SUBIDA DEL ARCHIVO EXCEL (AJAX)
    // =======================================================
    const formExcel = document.getElementById('formExcelUpload');

    if (formExcel) {
        formExcel.addEventListener('submit', (e) => {
            e.preventDefault(); // Evitamos que la página se recargue tradicionalmente

            // Capturamos el input file con el ID de tu HTML ('file_excel')
            const inputExcel = document.getElementById('file_excel');

            // Validamos que se haya seleccionado un archivo
            if (!inputExcel || !inputExcel.files || inputExcel.files.length === 0) {
                alert('Por favor, selecciona un archivo Excel (.xlsx o .xlsm) antes de continuar.');
                return;
            }

            // Preparamos los datos FormData
            const formData = new FormData();
            formData.append('file_excel', inputExcel.files[0]);
            formData.append('action', 'import_excel_utiles');

            // Tomamos la URL del action del formulario (<?= BASE_URL ?>config/upload.php)
            const urlTarget = formExcel.getAttribute('action');

            // Realizamos la petición Fetch
            fetch(urlTarget, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin' // Mantiene la cookie de sesión de cPanel
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Error en el servidor o ruta no encontrada.');
                }
                return response.json();
            })
            .then(data => {
                if (data.status === 'success' || data.success) {
                    alert('¡Éxito! Las listas se actualizaron correctamente.');
                    location.reload();
                } else {
                    alert('Error: ' + (data.message || 'No se pudo procesar el archivo.'));
                }
            })
            .catch(error => {
                console.error('Error durante la subida:', error);
                alert('Ocurrió un error al procesar la solicitud. Revisa la consola para más detalles.');
            });
        });
    }

    // =======================================================
    // 2. CÁLCULO EN TIEMPO REAL (TABLA DE REGISTRO DE ÚTILES)
    // =======================================================
    const inputsCantidad = document.querySelectorAll('.input-cant-entregada');

    inputsCantidad.forEach(input => {
        input.addEventListener('input', (e) => {
            const row = e.target.closest('tr');
            
            if (!row) return;

            const elemEsperada = row.querySelector('.cant-esperada');
            const statusBadge = row.querySelector('.badge-status');

            if (elemEsperada && statusBadge) {
                const esperada = parseInt(elemEsperada.textContent) || 0;
                const entregada = parseInt(e.target.value) || 0;

                if (entregada >= esperada) {
                    statusBadge.className = 'badge bg-success badge-status';
                    statusBadge.textContent = 'Completo';
                } else {
                    statusBadge.className = 'badge bg-warning text-dark badge-status';
                    statusBadge.textContent = 'Faltante';
                }
            }
        });
    });

});

// Cargar Vista Previa Modal
function verVistaPrevia(entregaId) {
    fetch(`views/obtener_comprobante.php?id=${entregaId}`)
        .then(response => response.text())
        .then(html => {
            document.getElementById('areaImpresionPDF').innerHTML = html;
            const modal = new bootstrap.Modal(document.getElementById('modalPreview'));
            modal.show();
        })
        .catch(err => alert("Error al cargar comprobante: " + err));
}

// Función de Impresión Directa
function imprimirEntrega(entregaId) {
    fetch(`views/obtener_comprobante.php?id=${entregaId}`)
        .then(response => response.text())
        .then(html => {
            document.getElementById('areaImpresionPDF').innerHTML = html;
            window.print();
        });
}

// Descargar en PDF mediante html2pdf.js
function descargarPDFEntrega(entregaId) {
    fetch(`views/obtener_comprobante.php?id=${entregaId}`)
        .then(response => response.text())
        .then(html => {
            const contenedor = document.getElementById('areaImpresionPDF');
            contenedor.innerHTML = html;

            const opt = {
                margin:       10,
                filename:     `Saint_Patrick_Utiles_Entrega_${entregaId}.pdf`,
                image:        { type: 'jpeg', quality: 0.98 },
                html2canvas:  { scale: 2 },
                jsPDF:        { unit: 'mm', format: 'a4', orientation: 'portrait' }
            };

            html2pdf().set(opt).from(contenedor).save();
        });
}

// Enviar Email de Recordatorio
function enviarRecordatorio(email, estudiante, faltantes) {
    const subject = encodeURIComponent(`Recordatorio de Útiles Pendientes - ${estudiante} (Saint Patrick School)`);
    const body = encodeURIComponent(`Estimado representante,\n\nEsperamos que se encuentre bien. Le recordamos que aún tiene ítems pendientes por entregar para el estudiante ${estudiante}:\n\n${faltantes}\n\nPor favor acercarse a la institución para completar la recepción.\n\nAtentamente,\nSaint Patrick School`);
    window.location.href = `mailto:${email}?subject=${subject}&body=${body}`;
}