document.addEventListener('DOMContentLoaded', () => {
    const formData = new FormData();
    formData.append('archivo', inputArchivo.files[0]);
    formData.append('action', 'upload_excel');

    fetch('config/upload.php', {
        method: 'POST',
        body: formData,
        credentials: 'same-origin' // 👈 OBLIGATORIO para enviar la cookie de sesión
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Archivo cargado con éxito');
        } else {
            console.error(data.message);
        }
    });
    // Cálculo en tiempo real en la tabla de registro de útiles
    const inputsCantidad = document.querySelectorAll('.input-cant-entregada');
    
    inputsCantidad.forEach(input => {
        input.addEventListener('input', (e) => {
            const row = e.target.closest('tr');
            const esperada = parseInt(row.querySelector('.cant-esperada').textContent);
            const entregada = parseInt(e.target.value) || 0;
            const statusBadge = row.querySelector('.badge-status');

            if (entregada >= esperada) {
                statusBadge.className = 'badge bg-success badge-status';
                statusBadge.textContent = 'Completo';
            } else {
                statusBadge.className = 'badge bg-warning text-dark badge-status';
                statusBadge.textContent = 'Faltante';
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