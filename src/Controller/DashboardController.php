<?php

namespace Drupal\mi_dashboard\Controller;

use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Block\BlockManagerInterface;
use Drupal\block_content\Entity\BlockContent;

class DashboardController extends ControllerBase {

  protected $blockManager;

  public function __construct(BlockManagerInterface $block_manager) {
    $this->blockManager = $block_manager;
  }

  public static function create(ContainerInterface $container) {
    return new static($container->get('plugin.manager.block'));
  }

  /**
   * Listado maestro unificado de bloques disponibles en el sistema.
   * Centraliza el ID técnico y el nombre legible.
   */
  public static function getBloquesDisponibles() {
    return [
      'views_block:who_s_new-block_1' => 'Vista: Usuarios Nuevos',
      'views_block:who_s_online-who_s_online_block' => 'Vista: Usuarios Online',
      'id_del_bloque_externo' => 'Bloque Custom: Métricas Externas',
    ];
  }

  public function build() {
    // Cargar la configuración guardada por el formulario
    $config = \Drupal::config('mi_dashboard.settings')->get('bloques') ?? [];

    // Obtener las llaves del listado maestro centralizado
    $bloques_maestros = array_keys(self::getBloquesDisponibles());

    $componentes_izq = [];
    $componentes_der = [];

    // Clasificar y asignar pesos por defecto si no existen en la config
    foreach ($bloques_maestros as $id) {
      // Reemplazamos caracteres conflictivos para la estructura del YAML de configuración
      $config_key = str_replace(':', '__', $id);

      // NUEVO: Verificar el estado del bloque. Si está explícitamente desactivado, saltarlo.
      $status = $config[$config_key]['status'] ?? 1;
      if ($status === 0) {
        continue;
      }
      $columna = $config[$config_key]['columna'] ?? 'izq';
      $peso = $config[$config_key]['peso'] ?? 0;

      if ($columna === 'izq') {
        $componentes_izq[$id] = $peso;
      } else {
        $componentes_der[$id] = $peso;
      }
    }

    // Ordenar los arrays internamente basándose en el valor del peso (asort)
    asort($componentes_izq);
    asort($componentes_der);

    return [
      '#theme' => 'mi_dashboard_template',
      '#bloque_izq' => $this->renderizarComponentes(array_keys($componentes_izq)),
      '#bloque_der' => $this->renderizarComponentes(array_keys($componentes_der)),
      '#attached' => [
        'library' => ['mi_dashboard/dashboard-styles'],
      ],
    ];
  }

    /**
   * Helper unificado que previene errores si un bloque o vista deja de existir.
   */
  private function renderizarComponentes(array $plugin_ids) {
    $render = [];
    $user = \Drupal::currentUser();

    foreach ($plugin_ids as $plugin_id) {
      // 1. Validar estrictamente si la definición del plugin existe en el sistema
      if (!$this->blockManager->hasDefinition($plugin_id)) {
        // El bloque no existe. Registramos el error en los logs (Watchdog) sin romper la página.
        \Drupal::logger('mi_dashboard')->error('El bloque con ID @id no existe o el módulo que lo provee fue desactivado.', [
          '@id' => $plugin_id,
        ]);
        
        // Opcional: Mostrar un mensaje visual para administradores en el dashboard
        if ($user->hasPermission('administer modules')) {
          $render[$plugin_id] = [
            '#markup' => '<div class="messages messages--warning">El bloque <strong>' . $plugin_id . '</strong> no fue encontrado. Verifica si el módulo está activo.</div>',
          ];
        }
        continue; // Pasa al siguiente bloque de la lista de forma segura
      }

      // 2. Controlar fallos internos en la instanciación mediante try/catch
      try {
        $block_plugin = $this->blockManager->createInstance($plugin_id, []);
        
        if ($block_plugin && $block_plugin->access($user)) {
          $render[$plugin_id] = $block_plugin->build();
        }
      }
      catch (\Exception $e) {
        // Captura cualquier error interno que ocurra dentro del código del bloque ajeno
        \Drupal::logger('mi_dashboard')->critical('Fallo al renderizar el bloque @id. Error: @message', [
          '@id' => $plugin_id,
          '@message' => $e->getMessage(),
        ]);
      }
    }
    return $render;
  }

}