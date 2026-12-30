<?php
// helpers/ContratosHelper.php - VERSIÓN 3 (Contratos V3)
class ContratosHelper {

    // ====================================================
    // CONFIGURACIÓN DE TIPOS DE LISTA
    // ====================================================
    private static function getConfiguracionPorTipoLista($tipo) {
        $config = [
            'DIRECCION_DOTACION' => [
                'area_origen_codigo'  => 'DIRECCION',
                'area_destino_codigo' => 'UAPYR',
                'estado_derivacion'   => 'DERIVADO_A_DOTACION',
                'estado_recepcion'    => 'EN_DOTACION',
            ],
            'DOTACION_DGAA' => [
                'area_origen_codigo'  => 'UAPYR',
                'area_destino_codigo' => 'DGAA',
                'estado_derivacion'   => 'EN_DGAA',
                'estado_recepcion'    => 'EN_DGAA',
            ],
            'DGAA_KARDEX_PLANILLAS' => [
                'area_origen_codigo'  => 'DIRECCION',
                'area_destino_codigo' => 'UAPYR', // Kardex/Planillas están en UAPYR
                'estado_derivacion'   => 'FINALIZADO',
                'estado_recepcion'    => 'FINALIZADO',
            ],
        ];
        if (!isset($config[$tipo])) {
            throw new Exception("Tipo de lista no válido: $tipo");
        }
        return $config[$tipo];
    }

    private static function getEstadoPorTipoLista($tipo_lista, $accion = 'recibida') {
        $config = self::getConfiguracionPorTipoLista($tipo_lista);
        return $accion === 'recibida' ? $config['estado_recepcion'] : $config['estado_derivacion'];
    }

    // ====================================================
    // LISTAS PENDIENTES DE RECEPCIÓN
    // ====================================================
    public static function getListasPendientesRecepcion($unidad_id = null) {
        if ($unidad_id === null) {
            $unidad_id = $_SESSION['user_unidad_id'];
        }
        return fetchAll("
            SELECT l.*, 
                   u_origen.nombre AS area_origen_nombre, 
                   u_origen.codigo AS area_origen_codigo,
                   u_destino.nombre AS area_destino_nombre, 
                   u_destino.codigo AS area_destino_codigo,
                   usr.nombre_completo AS derivado_por_nombre,
                   (SELECT COUNT(*) FROM lista_contratos_postulantes WHERE lista_id = l.id) AS total_postulantes
            FROM listas_contratos l
            LEFT JOIN unidades u_origen ON l.area_origen = u_origen.id
            LEFT JOIN unidades u_destino ON l.area_destino = u_destino.id
            LEFT JOIN usuarios usr ON l.derivado_por = usr.id
            WHERE l.area_destino = ? AND l.estado = 'ENVIADA'
            ORDER BY l.fecha_derivacion DESC
        ", [$unidad_id]);
    }

    // ====================================================
    // CONFIRMAR RECEPCIÓN
    // ====================================================
    public static function confirmarRecepcion($lista_id) {
        $db = db();
        try {
            $db->beginTransaction();

            $lista = fetchOne("SELECT * FROM listas_contratos WHERE id = ? AND estado = 'ENVIADA'", [$lista_id]);
            if (!$lista) throw new Exception("La lista no existe o ya fue recibida");
            if ($lista['area_destino'] != $_SESSION['user_unidad_id']) {
                throw new Exception('No tiene permisos para recibir esta lista');
            }

            query("UPDATE listas_contratos SET estado = 'RECIBIDA', fecha_recepcion = NOW(), recibido_por = ? WHERE id = ?",
                [$_SESSION['user_id'], $lista_id]);

            $nuevo_estado = self::getEstadoPorTipoLista($lista['tipo'], 'recibida');

            query("
                UPDATE postulantes p
                INNER JOIN lista_contratos_postulantes lcp ON p.id = lcp.postulante_id
                SET p.estado = ?
                WHERE lcp.lista_id = ?
            ", [$nuevo_estado, $lista_id]);

            $postulantes = fetchAll("SELECT postulante_id FROM lista_contratos_postulantes WHERE lista_id = ?", [$lista_id]);
            foreach ($postulantes as $p) {
                registrarMovimiento(
                    $p['postulante_id'], 'RECEPCION', $lista['area_origen'], $lista['area_destino'],
                    'Recepción confirmada de lista ' . $lista['numero_lista']
                );
            }

            $db->commit();
            return true;
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    // ====================================================
    // RECHAZAR LISTA
    // ====================================================
    public static function rechazarLista($lista_id, $motivo) {
        $db = db();
        if (empty($motivo)) throw new Exception('El motivo de rechazo es obligatorio');

        try {
            $db->beginTransaction();
            $lista = fetchOne("SELECT * FROM listas_contratos WHERE id = ? AND estado = 'ENVIADA'", [$lista_id]);
            if (!$lista) throw new Exception("La lista no existe o ya fue procesada");

            query("UPDATE listas_contratos SET estado = 'RECHAZADA', fecha_recepcion = NOW(), recibido_por = ?, observaciones_recepcion = ? WHERE id = ?",
                [$_SESSION['user_id'], $motivo, $lista_id]);

            query("
                UPDATE postulantes p
                INNER JOIN lista_contratos_postulantes lcp ON p.id = lcp.postulante_id
                SET p.estado = 'DEVUELTO_UNIDAD_ORIGEN', p.motivo_rechazo = ?, p.fecha_rechazo = NOW(), p.rechazado_por = ?
                WHERE lcp.lista_id = ?
            ", [$motivo, $_SESSION['user_id'], $lista_id]);

            $db->commit();
            return true;
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

        // ====================================================
    // CREAR LISTA Y DERIVAR (V3 con opción de agregar a existente)
    // ====================================================
    public static function crearLista($tipo, $postulantes_ids, $observaciones = null, $lista_existente_id = 0) {
        $db = db();
        try {
            $db->beginTransaction();

            $config = self::getConfiguracionPorTipoLista($tipo);

            $unidad_origen = getUnidadSistemaByCodigo($config['area_origen_codigo']);
            $unidad_destino = getUnidadSistemaByCodigo($config['area_destino_codigo']);
            if (!$unidad_origen || !$unidad_destino) {
                throw new Exception('No se encontraron las unidades de origen/destino');
            }

            if ($lista_existente_id > 0) {
                // Validar que la lista exista y esté ENVIADA
                $lista = fetchOne("SELECT * FROM listas_contratos WHERE id = ? AND tipo = ? AND estado = 'ENVIADA'", [$lista_existente_id, $tipo]);
                if (!$lista) throw new Exception('La lista seleccionada no está disponible o ya fue recibida');
                $lista_id = $lista_existente_id;
                $numero_lista = $lista['numero_lista'];
            } else {
                // Crear nueva lista
                $numero_lista = generarNumeroLista($tipo);
                query("
                    INSERT INTO listas_contratos 
                    (numero_lista, tipo, area_origen, area_destino, derivado_por, estado, observaciones_derivacion)
                    VALUES (?, ?, ?, ?, ?, 'ENVIADA', ?)
                ", [
                    $numero_lista, $tipo,
                    $unidad_origen['id'], $unidad_destino['id'],
                    $_SESSION['user_id'], $observaciones
                ]);
                $lista_id = lastInsertId();
            }

            foreach ($postulantes_ids as $postulante_id) {
                // Si se agrega a lista existente, verificar que no esté ya ahí
                if ($lista_existente_id > 0) {
                    $existe = fetchOne("SELECT id FROM lista_contratos_postulantes WHERE lista_id = ? AND postulante_id = ?", [$lista_id, $postulante_id]);
                    if (!$existe) {
                        query("INSERT INTO lista_contratos_postulantes (lista_id, postulante_id) VALUES (?, ?)", [$lista_id, $postulante_id]);
                    }
                } else {
                    query("INSERT INTO lista_contratos_postulantes (lista_id, postulante_id) VALUES (?, ?)", [$lista_id, $postulante_id]);
                }

                query("UPDATE postulantes SET estado = ? WHERE id = ?", [$config['estado_derivacion'], $postulante_id]);

                registrarMovimiento(
                    $postulante_id, 'DERIVACION', $unidad_origen['id'], $unidad_destino['id'],
                    'Derivado en lista ' . $numero_lista
                );
            }

            $db->commit();
            return ['success' => true, 'lista_id' => $lista_id, 'numero_lista' => $numero_lista];
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    // ====================================================
    // REACTIVAR TRÁMITE (Dirección o Dotación)
    // ====================================================
    public static function reactivarTramite($postulante_id) {
        $db = db();
        try {
            $db->beginTransaction();

            $p = fetchOne("SELECT * FROM postulantes WHERE id = ? AND estado = 'DEVUELTO_UNIDAD_ORIGEN'", [$postulante_id]);
            if (!$p) throw new Exception('El postulante no está en estado de devolución');

            $es_dotacion  = (strpos(strtolower($_SESSION['user_cargo'] ?? ''), 'dotacion') !== false);
            $es_direccion = ($_SESSION['user_unidad_codigo'] ?? '') === 'DIRECCION';
            $es_admin     = isAdmin() || isDirector();

            if (!$es_dotacion && !$es_direccion && !$es_admin) {
                throw new Exception('No tiene permisos para reactivar este trámite');
            }

            // Dotación reactiva → vuelve a EN_DOTACION
            // Dirección reactiva → vuelve a REGISTRADO_DIRECCION_RRHH
            $nuevo_estado = ($es_dotacion && !$es_direccion && !$es_admin)
                ? 'EN_DOTACION'
                : 'REGISTRADO_DIRECCION_RRHH';

            query("
                UPDATE postulantes 
                SET estado = ?, fecha_reactivacion = NOW(), motivo_rechazo = NULL, fecha_rechazo = NULL, rechazado_por = NULL
                WHERE id = ?
            ", [$nuevo_estado, $postulante_id]);

            registrarMovimiento(
                $postulante_id, 'REACTIVACION', null, $_SESSION['user_unidad_id'],
                'Trámite reactivado. Nuevo estado: ' . $nuevo_estado
            );

            $db->commit();
            return $nuevo_estado;
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    // ====================================================
    // EDITAR POSTULANTE (nuevo en V3)
    // ====================================================
    public static function editarPostulante($postulante_id, $datos, $motivo = null) {
        $db = db();
        try {
            $db->beginTransaction();

            $p = fetchOne("SELECT * FROM postulantes WHERE id = ?", [$postulante_id]);
            if (!$p) throw new Exception('Postulante no encontrado');
            if (!in_array($p['estado'], ['EN_DOTACION', 'APROBADO_DOTACION'])) {
                throw new Exception('No se puede editar en el estado actual: ' . $p['estado']);
            }

            $campos_permitidos = [
                'numero_ofma', 'nombre_completo', 'ci', 'cargo', 'tipo_contrato',
                'unidad_destino_id', 'fecha_inicio', 'fecha_fin',
                'fecha_solicitud', 'evaluacion', 'senador_id'
            ];
            $sets = [];
            $params = [];
            foreach ($campos_permitidos as $campo) {
                if (array_key_exists($campo, $datos)) {
                    $sets[] = "$campo = ?";
                    $params[] = $datos[$campo];
                }
            }
            if (empty($sets)) throw new Exception('No hay campos para actualizar');

            $params[] = $postulante_id;
            query("UPDATE postulantes SET " . implode(', ', $sets) . " WHERE id = ?", $params);

            registrarMovimiento(
                $postulante_id, 'EDICION', $_SESSION['user_unidad_id'], null,
                'Datos editados: ' . implode(', ', array_keys($datos)) . ($motivo ? " | Motivo: $motivo" : '')
            );

            $db->commit();
            return true;
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    // ====================================================
    // PASO 4: ASIGNAR N° DIC + DERIVAR A KARDEX/PLANILLAS
    // ====================================================
      public static function asignarDICyDerivar($postulantes_nro_dic, $observaciones = null, $lista_existente_id = 0) {
        $db = db();
        try {
            $db->beginTransaction();

            $unidad_direccion = getUnidadSistemaByCodigo('DIRECCION');
            $unidad_uapyr     = getUnidadSistemaByCodigo('UAPYR');

            if ($lista_existente_id > 0) {
                $lista = fetchOne("SELECT * FROM listas_contratos WHERE id = ? AND tipo = 'DGAA_KARDEX_PLANILLAS'", [$lista_existente_id]);
                if (!$lista) throw new Exception('La lista seleccionada no existe o no es válida');
                $lista_id = $lista_existente_id;
                $numero_lista = $lista['numero_lista'];
            } else {
                $numero_lista = generarNumeroLista('DGAA_KARDEX_PLANILLAS');
                query("
                    INSERT INTO listas_contratos 
                    (numero_lista, tipo, area_origen, area_destino, derivado_por, estado, observaciones_derivacion, fecha_recepcion, recibido_por)
                    VALUES (?, 'DGAA_KARDEX_PLANILLAS', ?, ?, ?, 'RECIBIDA', ?, NOW(), ?)
                ", [
                    $numero_lista,
                    $unidad_direccion['id'], $unidad_uapyr['id'],
                    $_SESSION['user_id'], $observaciones, $_SESSION['user_id']
                ]);
                $lista_id = lastInsertId();
            }

            foreach ($postulantes_nro_dic as $postulante_id => $nro_dic) {
                $nro_dic = sanitize($nro_dic);
                if (empty($nro_dic)) throw new Exception('N° DIC requerido para todos los postulantes');

                $existe = fetchOne("SELECT id FROM lista_contratos_postulantes WHERE nro_dic = ? AND postulante_id != ?", [$nro_dic, $postulante_id]);
                if ($existe) throw new Exception("El N° DIC $nro_dic ya está asignado a otro postulante");

                query("INSERT INTO lista_contratos_postulantes (lista_id, postulante_id, nro_dic) VALUES (?, ?, ?)",
                    [$lista_id, $postulante_id, $nro_dic]);

                query("UPDATE postulantes SET estado = 'FINALIZADO' WHERE id = ?", [$postulante_id]);

                registrarMovimiento($postulante_id, 'ASIGNACION_DIC', $_SESSION['user_unidad_id'], null, 'N° DIC asignado: ' . $nro_dic);
                registrarMovimiento($postulante_id, 'DERIVACION_KARDEX', $unidad_direccion['id'], $unidad_uapyr['id'], 'Derivado a Kardex/Planillas en lista ' . $numero_lista);
                registrarMovimiento($postulante_id, 'FINALIZACION', $_SESSION['user_unidad_id'], null, 'Trámite finalizado');
            }

            $db->commit();
            return ['success' => true, 'lista_id' => $lista_id, 'numero_lista' => $numero_lista];
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }
    // ====================================================
    // ESTADÍSTICAS
    // ====================================================
    public static function getEstadisticas() {
        return [
            'direccion_rrhh'     => fetchOne("SELECT COUNT(*) as total FROM postulantes WHERE estado = 'REGISTRADO_DIRECCION_RRHH'")['total'] ?? 0,
            'derivados_dotacion' => fetchOne("SELECT COUNT(*) as total FROM postulantes WHERE estado = 'DERIVADO_A_DOTACION'")['total'] ?? 0,
            'en_dotacion'        => fetchOne("SELECT COUNT(*) as total FROM postulantes WHERE estado = 'EN_DOTACION'")['total'] ?? 0,
            'aprobados_dotacion' => fetchOne("SELECT COUNT(*) as total FROM postulantes WHERE estado = 'APROBADO_DOTACION'")['total'] ?? 0,
            'rechazados'         => fetchOne("SELECT COUNT(*) as total FROM postulantes WHERE estado = 'DEVUELTO_UNIDAD_ORIGEN'")['total'] ?? 0,
            'derivados_dgaa'     => fetchOne("SELECT COUNT(*) as total FROM postulantes WHERE estado = 'DERIVADO_A_DGAA'")['total'] ?? 0,
            'en_dgaa'            => fetchOne("SELECT COUNT(*) as total FROM postulantes WHERE estado = 'EN_DGAA'")['total'] ?? 0,
            'finalizados'        => fetchOne("SELECT COUNT(*) as total FROM postulantes WHERE estado = 'FINALIZADO'")['total'] ?? 0,
            'total'              => fetchOne("SELECT COUNT(*) as total FROM postulantes")['total'] ?? 0,
        ];
    }
    // ====================================================
    // EDITAR POSTULANTE (Disponible en cualquier estado)
    // ====================================================
    public static function actualizarDatosPostulante($postulante_id, $datos, $motivo = null) {
        $db = db();
        try {
            $db->beginTransaction();

            $p = fetchOne("SELECT * FROM postulantes WHERE id = ?", [$postulante_id]);
            if (!$p) throw new Exception('Postulante no encontrado');

            $campos_permitidos = [
                'numero_ofma', 'nombre_completo', 'ci', 'cargo', 'tipo_contrato',
                'unidad_destino_id', 'fecha_inicio', 'fecha_fin',
                'fecha_solicitud', 'evaluacion', 'senador_id'
            ];
            
            $sets = [];
            $params = [];
            foreach ($campos_permitidos as $campo) {
                if (array_key_exists($campo, $datos)) {
                    // Si el campo viene vacío, lo guardamos como NULL
                    $valor = !empty($datos[$campo]) ? $datos[$campo] : null;
                    $sets[] = "$campo = ?";
                    $params[] = $valor;
                }
            }
            if (empty($sets)) throw new Exception('No hay campos para actualizar');

            $params[] = $postulante_id;
            query("UPDATE postulantes SET " . implode(', ', $sets) . " WHERE id = ?", $params);

            // Registrar en el timeline
            registrarMovimiento(
                $postulante_id, 'EDICION', $_SESSION['user_unidad_id'], null,
                'Datos corregidos/actualizados por el usuario. ' . ($motivo ? "Motivo: $motivo" : '')
            );

            $db->commit();
            return true;
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }



}