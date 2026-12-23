<?php

/**
 * Register the provider-neutral Cloud inventory module for the native iTop model.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

SetupWebPage::AddModule(__FILE__, 'br-cloud-datamodel/0.4.0', [
    'label' => 'Cloud data model',
    'category' => 'business',
    'itop_version' => '3.3.0',
    'dependencies' => [
        'itop-virtualization-mgmt/3.3.0',
        'itop-container-mgmt/3.3.0',
    ],
    'mandatory' => false,
    'visible' => true,
    'installer' => 'BRCloudAuditInstaller',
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
    && !class_exists(BRCloudAuditInstaller::class, false)
) {
    /**
     * Install cloud audits in the native iTop catalog.
     *
     * Responsibilities:
     *  - Resolve all shipped translations against the native name keys.
     *  - Check the base module definitions before creating missing records and links.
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
    final class BRCloudAuditInstaller extends ModuleInstallerAPI
    {
        private const DOMAIN = 'Cloud inventory';

        /**
         * Install each group of audits when upgrading past its introduction version.
         *
         * @param Config $oConfiguration Configuration of the target installation.
         * @param mixed $sPreviousVersion Previous module version, if installed.
         * @param mixed $sCurrentVersion Version being installed.
         * @throws \RuntimeException If a new definition has an ambiguous name or the icon is missing.
         */
        #[\Override]
        public static function AfterDataLoad(Config $oConfiguration, $sPreviousVersion, $sCurrentVersion): void
        {
            if (version_compare($sPreviousVersion, '0.4.0', '<')) {
                SetupLog::Info("|- Installing br-cloud-datamodel audits for version '$sCurrentVersion'.");
                $language = match ($oConfiguration->GetDefaultLanguage()) {
                    'DE DE' => 1,
                    'FR FR' => 2,
                    default => 0,
                };
                $domain = self::Find('AuditDomain', [self::DOMAIN]);
                if (!$domain) {
                    $icon = file_get_contents(
                        utils::GetCompiledEnvironmentPath().'br-cloud-datamodel/images/cloud-audit.svg'
                    );
                    if ($icon === false) {
                        throw new RuntimeException('Cannot read the cloud audit icon.');
                    }
                    $domain = MetaModel::NewObject('AuditDomain', [
                        'name' => self::DOMAIN,
                        'description' => [
                            'Review certificate renewal, resource use and management access.',
                            'Zertifikatserneuerung, Ressourcennutzung und administrative Zugriffe prüfen.',
                            'Vérifier le renouvellement des certificats, les ressources et les accès administratifs.',
                        ][$language],
                        'icon' => new ormDocument($icon, 'image/svg+xml', 'cloud-audit.svg'),
                    ]);
                    $domain->DBInsert();
                    SetupLog::Info("|  |- AuditDomain '".self::DOMAIN."' created.");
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
            $nic = "SELECT n FROM LogicalInterface AS n JOIN VirtualMachine AS vm ON n.virtualmachine_id = vm.id"
                ." WHERE vm.status != 'obsolete'";
            $ingress = "SELECT CloudFirewallRule WHERE direction = 'ingress' AND (logicalinterface_id IN ($nic)"
                ." OR security_group_id IN (SELECT g FROM CloudSecurityGroup AS g"
                ." JOIN lnkCloudSecurityGroupToLogicalInterface AS l ON l.security_group_id = g.id"
                ." WHERE g.status != 'obsolete' AND l.logicalinterface_id IN ($nic))"
                ." OR security_group_id IN (SELECT g FROM CloudSecurityGroup AS g"
                ." JOIN lnkCloudSecurityGroupToVirtualMachine AS l ON l.security_group_id = g.id"
                ." WHERE g.status != 'obsolete' AND l.virtualmachine_id IN "
                ."(SELECT vm2 FROM VirtualMachine AS vm2 WHERE vm2.status != 'obsolete')))";
            $access = "SELECT CloudFirewallRule WHERE (ISNULL(source_mac) OR source_mac = '')"
                ." AND (ISNULL(source_ip) OR source_ip IN ('', '0.0.0.0/0', '::/0', '0:0:0:0:0:0:0:0/0'))"
                ." AND (protocol = 'any' OR (protocol = 'tcp' AND ((ISNULL(port_range_start) "
                ."AND ISNULL(port_range_end))"
                ." OR (port_range_start <= %1\$d AND port_range_end >= %1\$d))))";
            $review = [
                'Check inventory coverage and the last complete sync. Confirm current use and cost with the owner.',
                'Inventarumfang und letzten vollständigen Abgleich prüfen. '
                    .'Nutzung und Kosten mit dem Betreiber klären.',
                'Vérifier la couverture et la dernière synchronisation complète. '
                    .'Confirmer l’usage et le coût avec le responsable.',
            ];
            $checkAccess = [
                'Verify the effective rule and approved exceptions. The configured '
                    .'source alone does not establish reachability.',
                'Wirksame Regel und genehmigte Ausnahmen prüfen. Die Quelle allein belegt keine Erreichbarkeit.',
                'Vérifier la règle effective et les exceptions approuvées. '
                    .'La source seule ne prouve pas l’accessibilité.',
            ];

            return [
                [
                    'name' => [
                        'Cloud - Access - Firewall rules',
                        'Cloud - Zugriff - Firewall-Regeln',
                        'Cloud - Accès - Règles de pare-feu',
                    ],
                    'description' => [
                        'Ingress rules on interfaces or assigned security groups.',
                        'Eingehende Regeln an Schnittstellen oder zugewiesenen Sicherheitsgruppen.',
                        'Règles entrantes des interfaces ou des groupes de sécurité affectés.',
                    ],
                    'scope' => $ingress,
                    'rules' => [
                        [
                            'name' => [
                                'SSH from any source (TCP 22)',
                                'SSH aus allen Netzen (TCP 22)',
                                'SSH depuis toute source (TCP 22)',
                            ],
                            'query' => sprintf($access, 22),
                            'description' => [
                                'This rule permits SSH from any source IP. Check who needs access.',
                                'Diese Regel erlaubt SSH von jeder Quell-IP. Berechtigten Personenkreis prüfen.',
                                'Cette règle autorise SSH depuis toute adresse IP. Vérifier les accès requis.',
                            ],
                            'process' => $checkAccess,
                        ],
                        [
                            'name' => [
                                'Remote Desktop from any source (TCP 3389)',
                                'Remotedesktop aus allen Netzen (TCP 3389)',
                                'Bureau à distance depuis toute source (TCP 3389)',
                            ],
                            'query' => sprintf($access, 3389),
                            'description' => [
                                'This rule permits Remote Desktop from any source IP. Check who needs access.',
                                'Diese Regel erlaubt Remotedesktop von jeder '
                                    .'Quell-IP. Berechtigten Personenkreis prüfen.',
                                'Cette règle autorise le bureau à distance depuis toute IP. Vérifier les accès requis.',
                            ],
                            'process' => $checkAccess,
                        ],
                    ],
                ],
                [
                    'name' => [
                        'Cloud - Lifecycle - Certificates',
                        'Cloud - Lebenszyklus - Zertifikate',
                        'Cloud - Cycle de vie - Certificats',
                    ],
                    'description' => [
                        'Certificates in production at audit time.',
                        'Zertifikate in Produktion zum Prüfzeitpunkt.',
                        'Certificats en production au moment de l’audit.',
                    ],
                    'scope' => "SELECT CloudCertificate "
                        ."WHERE status = 'production'",
                    'rules' => [
                        [
                            'name' => [
                                'Certificate expired',
                                'Zertifikat abgelaufen',
                                'Certificat expiré',
                            ],
                            'query' => "SELECT CloudCertificate "
                                ."WHERE valid_until <= NOW()",
                            'description' => [
                                'The certificate has expired. Check whether a replacement is in use.',
                                'Das Zertifikat ist abgelaufen. Prüfen, ob der Ersatz bereits aktiv ist.',
                                'Le certificat a expiré. Vérifier si son remplaçant est en service.',
                            ],
                            'process' => [
                                'Verify the certificate deployed on the service before taking action.',
                                'Das tatsächlich eingesetzte Zertifikat am Dienst prüfen.',
                                'Vérifier le certificat déployé sur le service avant toute intervention.',
                            ],
                        ],
                        [
                            'name' => [
                                'Certificate expires within 7 days',
                                'Zertifikat läuft innerhalb von 7 Tagen ab',
                                'Certificat expirant sous 7 jours',
                            ],
                            'query' => "SELECT CloudCertificate "
                                ."WHERE valid_until > NOW() AND valid_until <= DATE_ADD(NOW(), INTERVAL 7 DAY)",
                            'description' => [
                                'At most 7 days remain. Confirm renewal and deployment now.',
                                'Es bleiben höchstens 7 Tage. Erneuerung und Installation jetzt bestätigen.',
                                'Il reste au plus 7 jours. Confirmer le renouvellement et le déploiement.',
                            ],
                            'process' => [
                                'Check the replacement and escalate any pending deployment.',
                                'Ersatzzertifikat prüfen und ausstehende Bereitstellung eskalieren.',
                                'Vérifier le nouveau certificat et signaler tout retard de déploiement.',
                            ],
                        ],
                        [
                            'name' => [
                                'Certificate renewal reminder (30 days)',
                                'Zertifikatserneuerung planen (30 Tage)',
                                'Renouvellement à prévoir (30 jours)',
                            ],
                            'query' => "SELECT CloudCertificate "
                                ."WHERE valid_until > DATE_ADD(NOW(), INTERVAL 7 DAY) "
                                ."AND valid_until <= DATE_ADD(NOW(), INTERVAL 30 DAY)",
                            'description' => [
                                'More than 7 and at most 30 days remain. Check the renewal schedule.',
                                'Es bleiben mehr als 7 und höchstens 30 Tage. Erneuerung einplanen.',
                                'Il reste plus de 7 jours et au plus 30 jours. '
                                    .'Vérifier le calendrier de renouvellement.',
                            ],
                            'process' => [
                                'Check automatic renewal or agree on a deployment date.',
                                'Automatische Erneuerung prüfen oder Installationstermin vereinbaren.',
                                'Vérifier le renouvellement automatique ou planifier le déploiement.',
                            ],
                        ],
                    ],
                ],
                [
                    'name' => [
                        'Cloud - Usage - ALB forward actions',
                        'Cloud - Nutzung - ALB-Weiterleitungen',
                        'Cloud - Utilisation - Transferts ALB',
                    ],
                    'description' => [
                        'ALB actions forwarding to target groups in production.',
                        'Weiterleitungen produktiver ALBs an Zielgruppen.',
                        'Transferts des ALB en production vers des groupes cibles.',
                    ],
                    'scope' => "SELECT h FROM CloudApplicationLoadBalancerHttpRule AS h "
                        ."JOIN CloudApplicationLoadBalancerForwardingRule AS f ON h.forwarding_rule_id = f.id "
                        ."JOIN CloudApplicationLoadBalancer AS b ON f.load_balancer_id = b.id "
                        ."WHERE h.action = 'forward' AND b.status = 'production'",
                    'rules' => [
                        [
                            'name' => [
                                'Forward action uses an empty target group',
                                'Weiterleitung an leere Zielgruppe',
                                'Transfert vers un groupe vide',
                            ],
                            'query' => "SELECT a FROM CloudApplicationLoadBalancerHttpRule AS a "
                                ."WHERE a.target_group_id IN (SELECT grp FROM CloudLoadBalancerTargetGroup AS grp "
                                ."WHERE grp.id NOT IN (SELECT g FROM CloudLoadBalancerTargetGroup AS g "
                                ."JOIN CloudLoadBalancerTargetGroupMember AS m ON m.target_group_id = g.id))",
                            'description' => [
                                'No target is listed in this group. Check the forwarding destination.',
                                'Die Zielgruppe ist leer. Weiterleitungsziel prüfen.',
                                'Le groupe est vide. Vérifier la destination du transfert.',
                            ],
                            'process' => $review,
                        ],
                    ],
                ],
                [
                    'name' => [
                        'Cloud - Usage - Block volumes',
                        'Cloud - Nutzung - Blockvolumes',
                        'Cloud - Utilisation - Volumes de stockage',
                    ],
                    'description' => [
                        'Block volumes in production.',
                        'Blockvolumes in Produktion.',
                        'Volumes en production.',
                    ],
                    'scope' => "SELECT CloudBlockVolume "
                        ."WHERE status = 'production'",
                    'rules' => [
                        [
                            'name' => [
                                'Volume has no VM attachment',
                                'Volume ohne VM-Zuordnung',
                                'Volume sans machine virtuelle',
                            ],
                            'query' => "SELECT CloudBlockVolume "
                                ."WHERE id NOT IN (SELECT p FROM CloudBlockVolume AS p "
                                ."JOIN lnkCloudBlockVolumeToVirtualMachine AS m ON m.volume_id = p.id)",
                            'description' => [
                                'No VM is linked. Check whether the volume is still needed after migration.',
                                'Keine VM ist verknüpft. Bedarf nach der Migration prüfen.',
                                'Aucune machine liée. Vérifier le besoin après la migration.',
                            ],
                            'process' => $review,
                        ],
                    ],
                ],
                [
                    'name' => [
                        'Cloud - Usage - Classic load balancers',
                        'Cloud - Nutzung - Klassische Lastverteiler',
                        'Cloud - Utilisation - Répartiteurs classiques',
                    ],
                    'description' => [
                        'Classic load balancers in production.',
                        'Klassische Lastverteiler in Produktion.',
                        'Répartiteurs classiques en production.',
                    ],
                    'scope' => "SELECT CloudClassicLoadBalancer "
                        ."WHERE status = 'production'",
                    'rules' => [
                        [
                            'name' => [
                                'Load balancer has no network interfaces',
                                'Lastverteiler ohne Netzwerkschnittstellen',
                                'Répartiteur sans interface réseau',
                            ],
                            'query' => "SELECT CloudClassicLoadBalancer "
                                ."WHERE id NOT IN (SELECT p FROM CloudClassicLoadBalancer AS p "
                                ."JOIN lnkCloudClassicLoadBalancerToLogicalInterface "
                                ."AS m ON m.load_balancer_id = p.id)",
                            'description' => [
                                'No interfaces are assigned. Check the intended members.',
                                'Keine Schnittstellen zugeordnet. Vorgesehene Mitglieder prüfen.',
                                'Aucune interface affectée. Vérifier les membres prévus.',
                            ],
                            'process' => $review,
                        ],
                    ],
                ],
                [
                    'name' => [
                        'Cloud - Usage - IPsec gateways',
                        'Cloud - Nutzung - IPsec-Gateways',
                        'Cloud - Utilisation - Passerelles IPsec',
                    ],
                    'description' => [
                        'IPsec gateways still in inventory.',
                        'Nicht ausgemusterte IPsec-Gateways.',
                        'Passerelles IPsec encore en inventaire.',
                    ],
                    'scope' => "SELECT CloudIpsecGateway "
                        ."WHERE status != 'obsolete'",
                    'rules' => [
                        [
                            'name' => [
                                'IPsec gateway has no tunnels',
                                'IPsec-Gateway ohne Tunnel',
                                'Passerelle IPsec sans tunnel',
                            ],
                            'query' => "SELECT CloudIpsecGateway "
                                ."WHERE id NOT IN (SELECT p FROM CloudIpsecGateway AS p "
                                ."JOIN CloudIpsecTunnel AS m ON m.vpn_gateway_id = p.id)",
                            'description' => [
                                'No tunnel is listed. Check that the gateway still exists.',
                                'Kein Tunnel erfasst. Bestand beim Anbieter prüfen.',
                                'Aucun tunnel recensé. Vérifier que la passerelle existe toujours.',
                            ],
                            'process' => $review,
                        ],
                    ],
                ],
                [
                    'name' => [
                        'Cloud - Usage - NLB forwarding rules',
                        'Cloud - Nutzung - NLB-Weiterleitungsregeln',
                        'Cloud - Utilisation - Règles de transfert NLB',
                    ],
                    'description' => [
                        'Forwarding rules on NLBs still in inventory.',
                        'Weiterleitungsregeln nicht ausgemusterter NLBs.',
                        'Règles des NLB encore en inventaire.',
                    ],
                    'scope' => "SELECT f FROM CloudNetworkLoadBalancerForwardingRule AS f "
                        ."JOIN CloudNetworkLoadBalancer AS b ON f.load_balancer_id = b.id "
                        ."WHERE b.status != 'obsolete'",
                    'rules' => [
                        [
                            'name' => [
                                'Forwarding rule has no targets',
                                'Weiterleitungsregel ohne Ziele',
                                'Règle de transfert sans cible',
                            ],
                            'query' => "SELECT CloudNetworkLoadBalancerForwardingRule "
                                ."WHERE id NOT IN (SELECT p FROM CloudNetworkLoadBalancerForwardingRule AS p "
                                ."JOIN CloudNetworkLoadBalancerRuleTarget AS m ON m.rule_id = p.id)",
                            'description' => [
                                'No targets are assigned. Check the listener and its backend.',
                                'Keine Ziele zugeordnet. Listener und Backend prüfen.',
                                'Aucune cible affectée. Vérifier le port et les serveurs prévus.',
                            ],
                            'process' => $review,
                        ],
                    ],
                ],
                [
                    'name' => [
                        'Cloud - Usage - WireGuard gateways',
                        'Cloud - Nutzung - WireGuard-Gateways',
                        'Cloud - Utilisation - Passerelles WireGuard',
                    ],
                    'description' => [
                        'WireGuard gateways still in inventory.',
                        'Nicht ausgemusterte WireGuard-Gateways.',
                        'Passerelles WireGuard encore en inventaire.',
                    ],
                    'scope' => "SELECT CloudWireGuardGateway "
                        ."WHERE status != 'obsolete'",
                    'rules' => [
                        [
                            'name' => [
                                'WireGuard gateway has no peers',
                                'WireGuard-Gateway ohne Peers',
                                'Passerelle WireGuard sans pair',
                            ],
                            'query' => "SELECT CloudWireGuardGateway "
                                ."WHERE id NOT IN (SELECT p FROM CloudWireGuardGateway AS p "
                                ."JOIN CloudWireGuardPeer AS m ON m.vpn_gateway_id = p.id)",
                            'description' => [
                                'No peer is listed. Check that the gateway still exists.',
                                'Kein Peer erfasst. Bestand beim Anbieter prüfen.',
                                'Aucun pair recensé. Vérifier que la passerelle existe toujours.',
                            ],
                            'process' => $review,
                        ],
                    ],
                ],
            ];
        }
    }
}
