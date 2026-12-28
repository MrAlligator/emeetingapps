<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\SettingModel;
use CodeIgniter\HTTP\ResponseInterface;

class SettingController extends BaseController
{
    protected SettingModel $settingModel;

    public function __construct()
    {
        $this->settingModel = new SettingModel();
    }

    public function index()
    {
        if (!can_access_action('read', 'system-settings')) {
            return $this->show403(t('error_403_note'));
        }

        $allSettings = $this->settingModel->getAllSettings();
        $settingsMap = $this->settingModel->getAllKeyValue();

        $data = [
            'title'        => t('nav_sys_setting', 'Pengaturan Sistem'),
            'settings'     => $allSettings,
            'settings_map' => $settingsMap,
            'is_demo_lock' => !class_exists(\App\Enterprise\SettingManager::class),
        ];

        return view('setting/index', $data);
    }

    /**
     * Simpan pembaruan pengaturan sistem & custom branding
     */
    public function save(): ResponseInterface
    {
        if (!can_access_action('update', 'system-settings')) {
            return $this->response->setJSON([
                'success' => false,
                'message' => t('alert_access_setting'),
            ]);
        }

        if (class_exists(\App\Enterprise\SettingManager::class)) {
            return (new \App\Enterprise\SettingManager())->save($this->request, $this->response, $this->settingModel);
        }

        return $this->response->setJSON([
            'success' => false,
            'message' => t('demo_lock_settings_save', 'Simpan pengaturan & custom branding dikunci pada Edisi Demo Portofolio.'),
        ]);
    }
}
