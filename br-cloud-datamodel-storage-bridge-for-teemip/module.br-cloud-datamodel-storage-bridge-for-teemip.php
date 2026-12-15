<?php

/**
 * Register cloud storage address integration when IP Management is selected.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

SetupWebPage::AddModule(__FILE__, 'br-cloud-datamodel-storage-bridge-for-teemip/0.4.0', [
    'label' => 'Cloud storage integration with TeemIP',
    'category' => 'business',
    'itop_version' => '3.3.0',
    'dependencies' => [
        'br-cloud-datamodel-storage/0.4.0',
        'teemip-ip-mgmt/3.3.1 || !(teemip-ip-mgmt/0.0.0)',
    ],
    'mandatory' => false,
    'visible' => true,
    'auto_select' => 'SetupInfo::ModuleIsSelected("br-cloud-datamodel")'
        .' && SetupInfo::ModuleIsSelected("itop-storage-mgmt")'
        .' && SetupInfo::ModuleIsSelected("teemip-ip-mgmt")',
    'datamodel' => [],
    'webservice' => [],
    'data.struct' => [],
    'data.sample' => [],
    'doc.manual_setup' => '',
    'doc.more_information' => '',
    'settings' => [],
]);
