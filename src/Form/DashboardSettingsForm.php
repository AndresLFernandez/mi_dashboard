<?php

namespace Drupal\mi_dashboard\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\mi_dashboard\Controller\DashboardController;

class DashboardSettingsForm extends ConfigFormBase {

  protected function getEditableConfigNames() {
    return ['mi_dashboard.settings'];
  }

  public function getFormId() {
    return 'mi_dashboard_settings_form';
  }

  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('mi_dashboard.settings');

    // Listado maestro de todos los bloques disponibles
    $bloques_disponibles = DashboardController::getBloquesDisponibles();

    // NUEVO: Contenedor colapsable con instrucciones de uso para el administrador
    $form['instrucciones'] = [
      '#type' => 'details',
      '#title' => $this->t('Instrucciones y Notas de Uso'),
      '#open' => FALSE, // Se muestra cerrado por defecto
      '#attributes' => ['class' => ['messages', 'messages--info']],
    ];
    $form['instrucciones']['texto'] = [
      '#markup' => '<p>' . $this->t('Desde este panel puedes controlar de forma global la disposición de los bloques en el Dashboard Económico:') . '</p>' .
        '<ul>' .
        '<li><strong>' . $this->t('Columna:') . '</strong> ' . $this->t('Define si el componente se renderiza en el lado izquierdo o derecho.') . '</li>' .
        '<li><strong>' . $this->t('Orden (Peso):') . '</strong> ' . $this->t('Los números más bajos (ej. -10) se posicionan en la parte superior; los más altos abajo.') . '</li>' .
        '<li><strong>' . $this->t('Activo:') . '</strong> ' . $this->t('Si desmarcas la casilla, el bloque se saltará por completo en el renderizado.') . '</li>' .
        '</ul>' .
        '<p class="description"><em>' . $this->t('Nota: Si una vista o bloque custom de otro módulo es eliminado del sistema, el dashboard lo omitirá de forma segura sin generar errores en pantalla.') . '</em></p>',
    ];

    $form['bloques'] = [
      '#type' => 'table',
      '#header' => [
        $this->t('Bloque'),
        $this->t('Columna'),
        $this->t('Orden (Peso)'),
        $this->t('Activo'),
      ],
      '#empty' => $this->t('No hay bloques configurados.'),
    ];

    foreach ($bloques_disponibles as $id => $label) {
      $config_key = str_replace(':', '__', $id);
      
      $form['bloques'][$config_key]['label'] = [
        '#markup' => $label,
      ];

      $form['bloques'][$config_key]['columna'] = [
        '#type' => 'select',
        '#options' => [
          'izq' => $this->t('Izquierda'),
          'der' => $this->t('Derecha'),
        ],
        '#default_value' => $config->get("bloques.$config_key.columna") ?? 'izq',
      ];

      $form['bloques'][$config_key]['peso'] = [
        '#type' => 'weight',
        '#title_display' => 'invisible',
        '#default_value' => $config->get("bloques.$config_key.peso") ?? 0,
        '#delta' => 10,
      ];

      // NUEVO: Casilla de verificación para habilitar/deshabilitar
      $form['bloques'][$config_key]['status'] = [
        '#type' => 'checkbox',
        '#title_display' => 'invisible',
        // Por defecto el bloque estará activo si nunca se ha guardado su configuración
        '#default_value' => $config->get("bloques.$config_key.status") ?? 1,
      ];
    }

    return parent::buildForm($form, $form_state);
  }

  public function submitForm(array &$form, FormStateInterface $form_state) {
    $config = $this->config('mi_dashboard.settings');
    $valores = $form_state->getValue('bloques');

    foreach ($valores as $config_key => $datos) {
      $config->set("bloques.$config_key.columna", $datos['columna']);
      $config->set("bloques.$config_key.peso", (int) $datos['peso']);
      // Guardar el estado (1 o 0)
      $config->set("bloques.$config_key.status", (int) $datos['status']);
    }

    $config->save();
    parent::submitForm($form, $form_state);
  }
}