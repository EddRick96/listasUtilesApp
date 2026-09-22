/**
 * main.js - Lógica Principal del Frontend (Saint Patrick School)
 * Gestión de importación AJAX de Excel, cálculo dinámico de útiles y utilidades de exportación/impresión.
 */

document.addEventListener('DOMContentLoaded', function () {

    // =======================================================
    // 1. PROCESAMIENTO Y SUBIDA DEL ARCHIVO EXCEL (AJAX)
    // =======================================================
    const formExcel = document.getElementById('formExcelUpload');

    if (formExcel) {
        formExcel.addEventListener('submit', function (e) {
            e.preventDefault(); // Evita recarga tradicional de la página

            // Captura del input file (.xlsx / .xlsm)
            const inputExcel = document.getElementById('file_excel') || formExcel.querySelector('input[type="file"]');
            const btnSubmit = document.getElementById('btnSubmitExcel') || formExcel.querySelector('button[type="submit"]');
            const alertBox = document.getElementById('importAlert');

            // Validar selección de archivo
            if (!inputExcel || !inputExcel.files || inputExcel.files.length === 0) {
                alert('Por favor, selecciona un archivo Excel (.xlsx o .xlsm) antes de continuar.');
                return;
            }

            // Preparación del objeto FormData
            const formData = new FormData();
            formData.append('excel_file', inputExcel.files[0]);
            formData.append('action', 'import_excel_utiles');

            // Determinar la URL destino según la base del proyecto
            const baseUrl = window.BASE_URL || '.';
            const urlTarget = formExcel.getAttribute('action') && formExcel.getAttribute('action') !== '#'
                ? formExcel.getAttribute('action') 
                : `${baseUrl}/index.php?page=importar_excel`;

            // Estado visual de carga
            if (btnSubmit) {
                btnSubmit.disabled = true;
                btnSubmit.innerText = 'Procesando e importando...';
            }
            if (alertBox) {
                alertBox.classList.add('d-none');
            }

            // Petición AJAX Fetch
            fetch(urlTarget, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin' // Mantiene cookie de sesión
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`Error en el servidor (${response.status}) o ruta no encontrada.`);
                }
                return response.json();
            })
            .then(data => {
                if (alertBox) {
                    alertBox.classList.remove('d-none', 'alert-danger', 'alert-success');
                }

                if (data.status === 'success' || data.success) {
                    if (alertBox) {
                        alertBox.classList.add('alert-success');
                        alertBox.innerText = data.message || '¡Éxito! Las listas se actualizaron correctamente.';
                    } else {
                        alert('¡Éxito! Las listas se actualizaron correctamente.');
                    }
                    setTimeout(() => location.reload(), 1500);
                } else {
                    const errorMsg = data.message || 'No se pudo procesar el archivo.';
                    if (alertBox) {
                        alertBox.classList.add('alert-danger');
                        alertBox.innerText = 'Error: ' + errorMsg;
                    } else {
                        alert('Error: ' + errorMsg);
                    }
                }
            })
            .catch(error => {
                console.error('Error durante la subida:', error);
                if (alertBox) {
                    alertBox.classList.remove('d-none');
                    alertBox.classList.add('alert-danger');
                    alertBox.innerText = 'Ocurrió un error al procesar la solicitud.';
                } else {
                    alert('Ocurrió un error al procesar la solicitud. Revisa la consola para más detalles.');
                }
            })
            .finally(() => {
                if (btnSubmit) {
                    btnSubmit.disabled = false;
                    btnSubmit.innerText = 'Procesar e Importar';
                }
            });
        });
    }

    // =======================================================
    // 2. CÁLCULO EN TIEMPO REAL (TABLA DE REGISTRO DE ÚTILES)
    // =======================================================
    const inputsCantidad = document.querySelectorAll('.input-cant-entregada, input[name*="[cantidad_entregada]"]');

    inputsCantidad.forEach(input => {
        input.addEventListener('input', function (e) {
            const row = e.target.closest('tr');
            if (!row) return;

            const elemEsperada = row.querySelector('.cant-esperada') || row.querySelector('td:nth-child(2)');
            const statusBadge = row.querySelector('.badge-status') || row.querySelector('.badge');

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

// =======================================================
// 3. FUNCIONES GLOBALES DE COMPROBANTES Y RECORDATORIOS
// =======================================================

/**
 * Carga e inyecta la vista previa del comprobante dentro de un modal de Bootstrap
 */
function verVistaPrevia(entregaId) {
    const baseUrl = window.BASE_URL || '.';
    fetch(`${baseUrl}/index.php?page=comprobante&id=${entregaId}`)
        .then(response => response.text())
        .then(html => {
            const container = document.getElementById('areaImpresionPDF');
            if (container) {
                container.innerHTML = html;
                const modalElem = document.getElementById('modalPreview');
                if (modalElem) {
                    const modal = new bootstrap.Modal(modalElem);
                    modal.show();
                }
            }
        })
        .catch(err => alert("Error al cargar comprobante: " + err));
}

/**
 * Carga el comprobante y lanza el diálogo de impresión nativo del navegador
 */
function imprimirEntrega(entregaId) {
    const baseUrl = window.BASE_URL || '.';
    fetch(`${baseUrl}/index.php?page=comprobante&id=${entregaId}`)
        .then(response => response.text())
        .then(html => {
            const container = document.getElementById('areaImpresionPDF');
            if (container) {
                container.innerHTML = html;
                window.print();
            } else {
                // Si la ventana del comprobante está abierta directamente
                window.print();
            }
        })
        .catch(err => alert("Error al imprimir comprobante: " + err));
}

/**
 * Genera y descarga el comprobante en formato PDF usando la librería html2pdf.js
 */
function descargarPDFEntrega(entregaId) {
    const baseUrl = window.BASE_URL || '.';
    
    if (typeof html2pdf === 'undefined') {
        alert('La librería html2pdf.js no está cargada en esta página.');
        return;
    }

    fetch(`${baseUrl}/index.php?page=comprobante&id=${entregaId}`)
        .then(response => response.text())
        .then(html => {
            let contenedor = document.getElementById('areaImpresionPDF');
            
            // Si el contenedor no existe en la vista actual, creamos uno temporal
            let tempCreated = false;
            if (!contenedor) {
                contenedor = document.createElement('div');
                contenedor.id = 'areaImpresionPDF';
                contenedor.style.display = 'none';
                document.body.appendChild(contenedor);
                tempCreated = true;
            }

            contenedor.innerHTML = html;

            const opt = {
                margin:       10,
                filename:     `Saint_Patrick_Utiles_Entrega_${entregaId}.pdf`,
                image:        { type: 'jpeg', quality: 0.98 },
                html2canvas:  { scale: 2 },
                jsPDF:        { unit: 'mm', format: 'a4', orientation: 'portrait' }
            };

            html2pdf().set(opt).from(contenedor).save().then(() => {
                if (tempCreated) {
                    document.body.removeChild(contenedor);
                }
            });
        })
        .catch(err => alert("Error al generar PDF: " + err));
}

/**
 * Abre el cliente de correo predeterminado enviando un mail preescrito al representante
 */
function enviarRecordatorio(email, estudiante, faltantes) {
    const subject = encodeURIComponent(`Recordatorio de Útiles Pendientes - ${estudiante} (Saint Patrick School)`);
    const body = encodeURIComponent(`Estimado representante,\n\nEsperamos que se encuentre bien. Le recordamos que aún tiene ítems pendientes por entregar para el estudiante ${estudiante}:\n\n${faltantes}\n\nPor favor acercarse a la institución para completar la recepción.\n\nAtentamente,\nSaint Patrick School`);
    window.location.href = `mailto:${email}?subject=${subject}&body=${body}`;
}