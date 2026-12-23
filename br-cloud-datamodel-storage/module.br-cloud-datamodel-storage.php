<?php

/**
 * Register the optional provider-neutral storage model.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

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
    'auto_select' => 'SetupInfo::ModuleIsSelected("br-cloud-datamodel")'
        .' && SetupInfo::ModuleIsSelected("itop-storage-mgmt")',
    'installer' => 'BRCloudStorageAuditInstaller',
    'datamodel' => [],
    'webservice' => [],
    'data.struct' => [],
    'data.sample' => [],
    'doc.manual_setup' => '',
    'doc.more_information' => '',
    'settings' => [],
]);

// Metadata readers can load this file without the iTop setup API.
if (
    class_exists(ModuleInstallerAPI::class)
    && in_array('AfterDataLoad', get_class_methods(ModuleInstallerAPI::class), true)
    && !class_exists(BRCloudStorageAuditInstaller::class, false)
) {
    /**
     * Install NAS audits in the existing Cloud inventory domain.
     *
     * Responsibilities:
     *  - Resolve all shipped translations against the native name keys.
     *  - Check the storage module definitions before creating missing records and links.
     *
     * Notes:
     *  - Never revisit rules shipped in an earlier version, even if renamed or deleted.
     *
     * @phpstan-type Text array{string, string, string}
     * @phpstan-type Rule array{name: Text, query: string, description: Text, process: Text}
     * @phpstan-type Category array{name: Text, description: Text, scope: string, rules: list<Rule>}
     *
     * @since 0.4.0
     */
    final class BRCloudStorageAuditInstaller extends ModuleInstallerAPI
    {
        private const DOMAIN = 'Cloud inventory';

        /**
         * Install each group of audits when upgrading past its introduction version.
         *
         * @param Config $oConfiguration Configuration of the target installation.
         * @param mixed $sPreviousVersion Previous module version, if installed.
         * @param mixed $sCurrentVersion Version being installed.
         * @throws \RuntimeException If a new definition has an ambiguous name.
         */
        #[\Override]
        public static function AfterDataLoad(Config $oConfiguration, $sPreviousVersion, $sCurrentVersion): void
        {
            if (version_compare($sPreviousVersion, '0.4.0', '<')) {
                SetupLog::Info("|- Installing br-cloud-datamodel-storage audits for version '$sCurrentVersion'.");
                $language = match ($oConfiguration->GetDefaultLanguage()) {
                    'DE DE' => 1,
                    'FR FR' => 2,
                    default => 0,
                };
                $domain = self::Find('AuditDomain', [self::DOMAIN]);
                if (!$domain) {
                    return;
                }
                foreach (self::GetAudits() as $entry) {
                    $name = $entry['name'][$language];
                    $category = self::Find('AuditCategory', $entry['name']);
                    if (!$category) {
                        $category = MetaModel::NewObject('AuditCategory', [
                            'name' => $name,
                            'definition_set' => $entry['scope'],
                            'description' => $entry['description'][$language],
                            'ok_error_tolerance' => 0,
                            'warning_error_tolerance' => 25,
                        ]);
                        $category->DBInsert();
                        SetupLog::Info("|  |- AuditCategory '$name' created.");
                        MetaModel::NewObject('lnkAuditCategoryToAuditDomain', [
                            'category_id' => $category->GetKey(),
                            'domain_id' => $domain->GetKey(),
                        ])->DBInsert();
                        SetupLog::Info("|  |- Linked '$name' to '".self::DOMAIN."'.");
                    }
                    foreach ($entry['rules'] as $rule) {
                        if (self::Find('AuditRule', $rule['name'])) {
                            continue;
                        }
                        MetaModel::NewObject('AuditRule', [
                            'category_id' => $category->GetKey(),
                            'name' => $rule['name'][$language],
                            'description' => $rule['description'][$language],
                            'process' => $rule['process'][$language],
                            'query' => $rule['query'],
                            'valid_flag' => 'false',
                        ])->DBInsert();
                        SetupLog::Info("|  |- AuditRule '".$rule['name'][$language]."' created.");
                    }
                }
            }
        }

        /**
         * Find one native audit record by any of its reserved localized names.
         *
         * @param string $sClass Native audit class.
         * @param list<string> $aNames Accepted names for this entry.
         * @return \DBObject|null The existing record, or null when it needs creating.
         * @throws RuntimeException If the names match several records.
         */
        private static function Find(string $sClass, array $aNames): ?\DBObject
        {
            $search = new DBObjectSearch($sClass);
            $search->AddCondition('name', array_unique($aNames), 'IN');
            $rows = new DBObjectSet($search);
            if ($rows->Count() > 1) {
                throw new RuntimeException("Ambiguous $sClass: ".$aNames[0]);
            }
            return $rows->Fetch() ?: null;
        }

        /** @return list<Category> Audit categories and rules introduced in 0.4.0. */
        public static function GetAudits(): array
        {
            $review = [
                'Check inventory coverage and the last complete sync. Confirm current use and cost with the owner.',
                'Inventarumfang und letzten vollständigen Abgleich prüfen. '
                    .'Nutzung und Kosten mit dem Betreiber klären.',
                'Vérifier la couverture et la dernière synchronisation complète. '
                    .'Confirmer l’usage et le coût avec le responsable.',
            ];

            return [
                [
                    'name' => [
                        'Cloud - Usage - NAS clusters',
                        'Cloud - Nutzung - NAS-Cluster',
                        'Cloud - Utilisation - Clusters NAS',
                    ],
                    'description' => [
                        'NAS clusters in production.',
                        'NAS-Cluster in Produktion.',
                        'Clusters NAS en production.',
                    ],
                    'scope' => "SELECT CloudNAS "
                        ."WHERE status = 'production'",
                    'rules' => [
                        [
                            'name' => [
                                'NAS cluster has no shares',
                                'NAS-Cluster ohne Freigaben',
                                'Cluster NAS sans partage',
                            ],
                            'query' => "SELECT CloudNAS "
                                ."WHERE id NOT IN (SELECT p FROM CloudNAS AS p "
                                ."JOIN NASFileSystem AS m ON m.nas_id = p.id)",
                            'description' => [
                                'No shares are listed. Confirm the need for the provisioned capacity.',
                                'Keine Freigaben erfasst. Bedarf der bereitgestellten Kapazität prüfen.',
                                'Aucun partage recensé. Confirmer le besoin de capacité.',
                            ],
                            'process' => $review,
                        ],
                    ],
                ],
            ];
        }
    }
}
