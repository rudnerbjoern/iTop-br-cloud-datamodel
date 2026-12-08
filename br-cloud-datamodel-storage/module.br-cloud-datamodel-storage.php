<?php
/** Register the optional provider-neutral storage model. */

SetupWebPage::AddModule(__FILE__, 'br-cloud-datamodel-storage/0.4.0', [
    'label' => 'Cloud integration with Storage Management',
    'category' => 'business',
    'itop_version' => '3.3.0',
    'dependencies' => [
        'br-cloud-datamodel/0.4.0',
        'itop-storage-mgmt/3.3.0 || !(itop-storage-mgmt/0.0.0)',
    ],
    'mandatory' => false,
    'visible' => true,
    'auto_select' => 'SetupInfo::ModuleIsSelected("br-cloud-datamodel") && SetupInfo::ModuleIsSelected("itop-storage-mgmt")',
    'datamodel' => [],
    'webservice' => [],
    'data.struct' => [],
    'data.sample' => [],
    'doc.manual_setup' => '',
    'doc.more_information' => '',
    'settings' => [],
]);
