<?php
require_once __DIR__ . '/../config/database.php';

class ListaUtiles {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    /**
     * Obtiene el catálogo de cursos.
     */
    public function getCursos(): array {
        $stmt = $this->db->query("SELECT id, nombre FROM cursos ORDER BY id ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene los ítems requeridos para un curso específico desde la plantilla listas_curso.
     */
    public function getUtilesByCurso(int $curso_id): array {
    $stmt = $this->db->prepare("
            SELECT 
                lc.item_id,
                lc.item_id AS id, 
                i.nombre_item, 
                lc.cantidad_esperada 
            FROM listas_curso lc
            INNER JOIN items_catalogo i ON lc.item_id = i.id
            WHERE lc.curso_id = :curso_id
            ORDER BY i.nombre_item ASC
        ");
    $stmt->execute([':curso_id' => $curso_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

    /**
     * Obtiene la plantilla maestra de listas asignadas por curso.
     */
    public function getAllUtiles(): array {
        $stmt = $this->db->query("
            SELECT 
                lc.id, 
                c.nombre AS curso, 
                i.nombre_item, 
                lc.cantidad_esperada 
            FROM listas_curso lc
            INNER JOIN cursos c ON lc.curso_id = c.id
            INNER JOIN items_catalogo i ON lc.item_id = i.id
            ORDER BY c.id ASC, i.nombre_item ASC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Inserta/actualiza un ítem en el catálogo general y lo vincula a un curso.
     */
    public function guardarItemCurso(int $curso_id, string $nombre_item, int $cantidad): bool {
        try {
            $this->db->beginTransaction();

            // 1. Buscar o registrar en items_catalogo
            $stmtItem = $this->db->prepare("SELECT id FROM items_catalogo WHERE nombre_item = :nombre LIMIT 1");
            $stmtItem->execute([':nombre' => trim($nombre_item)]);
            $item = $stmtItem->fetch(PDO::FETCH_ASSOC);

            if ($item) {
                $item_id = $item['id'];
            } else {
                $stmtNew = $this->db->prepare("INSERT INTO items_catalogo (nombre_item) VALUES (:nombre)");
                $stmtNew->execute([':nombre' => trim($nombre_item)]);
                $item_id = $this->db->lastInsertId();
            }

            // 2. Vincular ítem y cantidad esperada en listas_curso
            $stmtLista = $this->db->prepare("
                INSERT INTO listas_curso (curso_id, item_id, cantidad_esperada)
                VALUES (:curso_id, :item_id, :cantidad)
                ON DUPLICATE KEY UPDATE cantidad_esperada = :cantidad
            ");
            $stmtLista->execute([
                ':curso_id' => $curso_id,
                ':item_id'  => $item_id,
                ':cantidad' => $cantidad
            ]);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            return false;
        }
    }

    /**
     * Registra la entrega de útiles asociando padre, estudiante, recepcion_listas y detalle_recepcion.
     */
    public function registrarEntrega(array $datosHeader, array $items): mixed {
        try {
            $this->db->beginTransaction();

            // 1. Gestionar Padre/Representante
            $stmtPadreCheck = $this->db->prepare("SELECT id FROM padres WHERE email = :email LIMIT 1");
            $stmtPadreCheck->execute([':email' => $datosHeader['email']]);
            $padre = $stmtPadreCheck->fetch(PDO::FETCH_ASSOC);

            if ($padre) {
                $padre_id = $padre['id'];
                $stmtPadreUpdate = $this->db->prepare("
                    UPDATE padres 
                    SET nombre_completo = :nombre, telefono = :telefono, parentesco = :parentesco 
                    WHERE id = :id
                ");
                $stmtPadreUpdate->execute([
                    ':nombre'     => $datosHeader['tutor'],
                    ':telefono'   => $datosHeader['telefono'],
                    ':parentesco' => $datosHeader['parentesco'],
                    ':id'         => $padre_id
                ]);
            } else {
                $stmtPadreInsert = $this->db->prepare("
                    INSERT INTO padres (nombre_completo, telefono, email, parentesco) 
                    VALUES (:nombre, :telefono, :email, :parentesco)
                ");
                $stmtPadreInsert->execute([
                    ':nombre'     => $datosHeader['tutor'],
                    ':telefono'   => $datosHeader['telefono'],
                    ':email'      => $datosHeader['email'],
                    ':parentesco' => $datosHeader['parentesco']
                ]);
                $padre_id = $this->db->lastInsertId();
            }

            // 2. Registrar Estudiante
            $stmtEstudiante = $this->db->prepare("
                INSERT INTO estudiantes (padre_id, curso_id, nombre_completo) 
                VALUES (:padre_id, :curso_id, :nombre)
            ");
            $stmtEstudiante->execute([
                ':padre_id' => $padre_id,
                ':curso_id' => $datosHeader['curso_id'],
                ':nombre'   => $datosHeader['estudiante']
            ]);
            $estudiante_id = $this->db->lastInsertId();

            // 3. Evaluar estado general de la recepción
            $itemsFaltantes = 0;
            foreach ($items as $item) {
                if ($item['cantidad_entregada'] < $item['cantidad_esperada']) {
                    $itemsFaltantes++;
                }
            }
            $estadoGeneral = ($itemsFaltantes === 0) ? 'Completo' : 'Incompleto';

            // 4. Crear registro en recepcion_listas
            $stmtRecepcion = $this->db->prepare("
                INSERT INTO recepcion_listas (estudiante_id, usuario_id, estado_general, items_faltantes, fecha_recepcion, observaciones_generales) 
                VALUES (:estudiante_id, :usuario_id, :estado_general, :items_faltantes, NOW(), :observaciones)
            ");
            $stmtRecepcion->execute([
                ':estudiante_id'  => $estudiante_id,
                ':usuario_id'     => $_SESSION['user_id'] ?? null,
                ':estado_general' => $estadoGeneral,
                ':items_faltantes' => $itemsFaltantes,
                ':observaciones'  => $datosHeader['observaciones'] ?? null
            ]);
            $recepcion_id = $this->db->lastInsertId();

            // 5. Insertar detalle en detalle_recepcion
            $stmtDetalle = $this->db->prepare("
                INSERT INTO detalle_recepcion (recepcion_id, item_id, cantidad_esperada, cantidad_entregada, estado, fecha_reposicion, observaciones)
                VALUES (:recepcion_id, :item_id, :esperada, :entregada, :estado, :reposicion, :obs)
            ");

            foreach ($items as $item) {
                $estado = ($item['cantidad_entregada'] >= $item['cantidad_esperada']) ? 'Completo' : 'Faltante';
                $stmtDetalle->execute([
                    ':recepcion_id' => $recepcion_id,
                    ':item_id'      => $item['item_id'],
                    ':esperada'     => $item['cantidad_esperada'],
                    ':entregada'    => $item['cantidad_entregada'],
                    ':estado'       => $estado,
                    ':reposicion'   => !empty($item['fecha_reposicion']) ? $item['fecha_reposicion'] : null,
                    ':obs'          => $item['observaciones'] ?? null
                ]);
            }

            $this->db->commit();
            return $recepcion_id;
        } catch (Exception $e) {
            $this->db->rollBack();
            return false;
        }
    }

    /**
     * Obtiene el listado consolidado de recepciones registradas en el sistema.
     */
    public function getAllEntregas(): array {
        $sql = "
            SELECT 
                r.id,
                r.estado_general,
                r.fecha_recepcion,
                e.nombre_completo AS estudiante_nombre,
                c.nombre AS curso,
                p.nombre_completo AS padre_nombre,
                p.email AS padre_email,
                p.telefono AS padre_telefono,
                COUNT(d.id) AS total_items,
                SUM(CASE WHEN d.estado = 'Faltante' THEN 1 ELSE 0 END) AS items_faltantes
            FROM recepcion_listas r
            INNER JOIN estudiantes e ON r.estudiante_id = e.id
            INNER JOIN cursos c ON e.curso_id = c.id
            INNER JOIN padres p ON e.padre_id = p.id
            LEFT JOIN detalle_recepcion d ON r.id = d.recepcion_id
            GROUP BY 
                r.id, 
                r.estado_general, 
                r.fecha_recepcion, 
                e.nombre_completo, 
                c.nombre, 
                p.nombre_completo, 
                p.email, 
                p.telefono
            ORDER BY r.fecha_recepcion DESC
        ";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene el detalle completo de una recepción individual.
     */
    public function getEntregaById(int $id): ?array {
    $stmt = $this->db->prepare("
        SELECT 
            r.id,
            r.estado_general,
            r.fecha_recepcion,
            e.nombre_completo AS nombre_estudiante,
            c.nombre AS curso,
            c.id AS curso_id,
            p.nombre_completo AS nombre_padre,
            p.email AS email_padre,
            p.telefono AS telefono_padre,
            p.parentesco,
            COALESCE(SUM(CASE WHEN d.estado = 'Faltante' THEN 1 ELSE 0 END), 0) AS items_faltantes
            FROM recepcion_listas r
            INNER JOIN estudiantes e ON r.estudiante_id = e.id
            INNER JOIN cursos c ON e.curso_id = c.id
            INNER JOIN padres p ON e.padre_id = p.id
            LEFT JOIN detalle_recepcion d ON r.id = d.recepcion_id
            WHERE r.id = :id
            GROUP BY 
                r.id, 
                r.estado_general, 
                r.fecha_recepcion, 
                e.nombre_completo, 
                c.nombre, 
                c.id, 
                p.nombre_completo, 
                p.email, 
                p.telefono, 
                p.parentesco
            LIMIT 1
        ");
        $stmt->execute([':id' => $id]);
        $header = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$header) return null;

        $stmtDetails = $this->db->prepare("
            SELECT 
                d.id,
                d.item_id,
                i.nombre_item,
                d.cantidad_esperada,
                d.cantidad_entregada,
                d.estado,
                d.fecha_reposicion,
                d.observaciones
            FROM detalle_recepcion d
            INNER JOIN items_catalogo i ON d.item_id = i.id
            WHERE d.recepcion_id = :id
        ");
        $stmtDetails->execute([':id' => $id]);
        $header['detalles'] = $stmtDetails->fetchAll(PDO::FETCH_ASSOC);

        return $header;
    }

    /**
     * Genera el conteo de ítems procesados (recibidos vs esperados) filtrado opcionalmente por curso.
     */
    public function getConteoItemsProcesados(?int $curso_id = null): array {
        $sql = "
            SELECT 
                i.nombre_item,
                SUM(d.cantidad_entregada) AS total_entregado,
                SUM(d.cantidad_esperada) AS total_esperado
            FROM detalle_recepcion d
            INNER JOIN items_catalogo i ON d.item_id = i.id
            INNER JOIN recepcion_listas r ON d.recepcion_id = r.id
            INNER JOIN estudiantes e ON r.estudiante_id = e.id
        ";

        if ($curso_id && $curso_id > 0) {
            $sql .= " WHERE e.curso_id = :curso_id ";
        }

        $sql .= " GROUP BY i.id, i.nombre_item ORDER BY total_entregado DESC";

        $stmt = $this->db->prepare($sql);
        if ($curso_id && $curso_id > 0) {
            $stmt->bindValue(':curso_id', $curso_id, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}