<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/common.php';
require_once __DIR__ . '/../libs/local.php';

class DysonConfig extends IPSModuleStrict
{
    use Dyson\StubsCommonLib;
    use DysonLocalLib;

    public function __construct(int $InstanceID)
    {
        parent::__construct($InstanceID);

        $this->CommonConstruct(__DIR__);
    }

    public function __destruct()
    {
        $this->CommonDestruct();
    }

    public function Create(): void
    {
        parent::Create();

        $this->RegisterPropertyBoolean('module_disable', false);

        // nicht im Formular, nur per IPS_SetProperty(): false schaltet die Zertifikatsprüfung bei der Dyson-Cloud ab
        $this->RegisterPropertyBoolean('ssl_verify', true);

        if (IPS_GetKernelVersion() < 7.0) {
            $this->RegisterPropertyInteger('ImportCategoryID', 0);
        }

        $this->RegisterPropertyString('user', '');
        $this->RegisterPropertyString('password', '');
        $this->RegisterPropertyString('country', '');

        $this->RegisterAttributeString('Auth', '');

        $this->RegisterAttributeString('UpdateInfo', json_encode([]));
        $this->RegisterAttributeString('ModuleStats', json_encode([]));
    }

    private function CheckModuleConfiguration(): array
    {
        $r = [];

        $user = $this->ReadPropertyString('user');
        if ($user == '') {
            $this->SendDebug(__FUNCTION__, '"user" is needed', 0);
            $r[] = $this->Translate('Username must be specified');
        }

        $password = $this->ReadPropertyString('password');
        if ($password == '') {
            $this->SendDebug(__FUNCTION__, '"password" is needed', 0);
            $r[] = $this->Translate('Password must be specified');
        }

        return $r;
    }

    private function CheckModuleUpdate(array $oldInfo, array $newInfo): array
    {
        $r = [];

        if ($this->version2num($oldInfo) < $this->version2num('2.23') && $this->ReadPropertyString('country') == 'AU') {
            $r[] = $this->Translate('Country code of Austria changes from \'AU\' to \'AT\'');
        }

        return $r;
    }

    private function CompleteModuleUpdate(array $oldInfo, array $newInfo): string
    {
        if ($this->version2num($oldInfo) < $this->version2num('2.23') && $this->ReadPropertyString('country') == 'AU') {
            IPS_SetProperty($this->InstanceID, 'country', 'AT');
        }

        return '';
    }

    public function ApplyChanges(): void
    {
        parent::ApplyChanges();

        $propertyNames = [];
        if (IPS_GetKernelVersion() < 7.0) {
            $propertyNames[] = 'ImportCategoryID';
        }
        $this->MaintainReferences($propertyNames);

        if ($this->CheckPrerequisites() != false) {
            $this->MaintainStatus(self::$IS_INVALIDPREREQUISITES);
            return;
        }

        if ($this->CheckUpdate() != false) {
            $this->MaintainStatus(self::$IS_UPDATEUNCOMPLETED);
            return;
        }

        if ($this->CheckConfiguration() != false) {
            $this->MaintainStatus(self::$IS_INVALIDCONFIG);
            return;
        }

        $module_disable = $this->ReadPropertyBoolean('module_disable');
        if ($module_disable) {
            $this->MaintainStatus(IS_INACTIVE);
            return;
        }

        $this->MaintainStatus(IS_ACTIVE);
    }

    private function getConfiguratorValues(): array
    {
        $user = $this->ReadPropertyString('user');
        $password = $this->ReadPropertyString('password');
        $country = $this->ReadPropertyString('country');

        $entries = [];

        if ($this->CheckStatus() == self::$STATUS_INVALID) {
            $this->SendDebug(__FUNCTION__, $this->GetStatusText() . ' => skip', 0);
            return $entries;
        }

        if ($this->GetStatus() == IS_INACTIVE) {
            $this->SendDebug(__FUNCTION__, 'instance is inactive, skip', 0);
            return $entries;
        }

        $this->MaintainStatus(IS_ACTIVE);

        if (IPS_GetKernelVersion() < 7.0) {
            $catID = $this->ReadPropertyInteger('ImportCategoryID');
            $location = $this->GetConfiguratorLocation($catID);
        } else {
            $location = '';
        }

        $devices = $this->getDeviceList();
        $this->SendDebug(__FUNCTION__, 'devices=' . $this->MaskDebug($devices), 0);

        $guid = '{D1A42861-0280-E373-A07E-EC51D3B43951}';
        $instIDs = (array) IPS_GetInstanceListByModuleID($guid);

        if (is_array($devices) && count($devices)) {
            foreach ($devices as $device) {
                $this->SendDebug(__FUNCTION__, 'device=' . $this->MaskDebug($device), 0);

                /*
                03.07.2026, 17:16:42 | getConfiguratorValues | device=Array
                (
                    [serialNumber] => VS9-EU-NAB1633A
                    [name] => Wohnzimmer
                    [type] => 438
                    [connectedConfiguration] => Array
                        (
                            [mqtt] => Array
                                (
                                    [remoteBrokerType] => wss
                                    [localBrokerCredentials] => ***
                                    [mqttRootTopicLevel] => 438
                                )

                            [firmware] => Array
                                (
                                    [version] => ECG2PF.02.06.003.0002
                                    [autoUpdateEnabled] => 1
                                    [newVersionAvailable] =>
                                    [capabilities] => Array
                                        (
                                            [0] => AdvanceOscillationDay1
                                            [1] => Scheduling
                                            [2] => EnvironmentalData
                                            [3] => ExtendedAQ
                                            [4] => ChangeWifi
                                        )

                                    [minimumAppVersion] => 4.1.8
                                )

                        )

                    [variant] =>
                    [model] => TP04
                    [category] => ec
                    [connectionCategory] => lecAndWifi
                    [productName] => Dyson Pure Cool™
                )

                03.07.2026, 17:26:53 | getConfiguratorValues | device=Array
                (
                    [serialNumber] => Y5D-EU-TDA6115A
                    [name] => Esszimmer
                    [type] => 438K
                    [connectedConfiguration] => Array
                        (
                            [mqtt] => Array
                                (
                                    [remoteBrokerType] => wss
                                    [localBrokerCredentials] => ***
                                    [mqttRootTopicLevel] => 438K
                                )

                            [firmware] => Array
                                (
                                    [version] => ECG2PF.07.03.000.0020
                                    [autoUpdateEnabled] => 1
                                    [newVersionAvailable] =>
                                    [capabilities] => Array
                                        (
                                            [0] => AdvanceOscillationDay1
                                            [1] => Scheduling
                                            [2] => EnvironmentalData
                                            [3] => ExtendedAQ
                                            [4] => ChangeWifi
                                        )

                                    [minimumAppVersion] =>
                                )

                        )

                    [variant] => K
                    [model] => TP09
                    [category] => ec
                    [connectionCategory] => lecAndWifi
                    [productName] => Dyson Purifier Cool™ Formaldehyde
                )

                 */

                $serial = (string) ($device['serialNumber'] ?? '');
                $name = (string) ($device['name'] ?? '');
                $product_type = (string) ($device['type'] ?? '');
                $product_variant = (string) ($device['variant'] ?? '');
                if ($serial == '' || $product_type == '') {
                    $this->SendDebug(__FUNCTION__, 'missing serialNumber/type, skip', 0);
                    continue;
                }
                if (strlen($product_type) == 3 && $product_variant != '') {
                    $product_type .= $product_variant;
                }
                $this->SendDebug(__FUNCTION__, 'type="' . $device['type'] . '", variant="' . $product_variant . '" => ' . $product_type, 0);

                $local_credentials = (string) $this->GetArrayElem($device, 'connectedConfiguration.mqtt.localBrokerCredentials', '');
                $local_password = $local_credentials != '' ? $this->decryptPassword($local_credentials) : false;
                $this->SendDebug(__FUNCTION__, 'local_password ' . ($local_password != false ? 'decrypted' : 'not available'), 0);
                $topics = [];
                foreach (['current', 'faults', 'connection', 'software', 'summary'] as $sub) {
                    $topics[] = [
                        'Topic' => $product_type . '/' . $serial . '/status/' . $sub,
                        'QoS'   => 0
                    ];
                }

                $instanceID = 0;
                foreach ($instIDs as $instID) {
                    if (@IPS_GetProperty($instID, 'serial') == $serial && @IPS_GetProperty($instID, 'user') == $user) {
                        $this->SendDebug(__FUNCTION__, 'instance found: ' . IPS_GetName($instID) . ' (' . $instID . ')', 0);
                        $instanceID = $instID;
                        break;
                    }
                }

                $entry = [
                    'instanceID'           => $instanceID,
                    'serial'               => $serial,
                    'name'                 => $name,
                    'product_type'         => $product_type,
                    'create'               => [
                        [
                            'moduleID'      => $guid,
                            'location'      => $location,
                            'info'          => 'Dyson ' . $product_type . ' (#' . $serial . ')',
                            'configuration' => [
                                'user'          => $user,
                                'password'      => $password,
                                'country'       => $country,
                                'serial'        => $serial,
                                'product_type'  => $product_type,
                            ]
                        ],
                        [
                            'moduleID'      => '{F7A0DD2E-7684-95C0-64C2-D2A9DC47577B}', // MQTT Client
                            'info'          => 'Dyson ' . $product_type . ' (#' . $serial . ')',
                            'configuration' => [
                                'UserName'      => $serial,
                                'Password'      => $local_password,
                                'ClientID'      => 'symcon',
                                'Subscriptions' => json_encode($topics)
                            ],
                        ],
                        [
                            'moduleID'      => '{3CFF0FD9-E306-41DB-9B5A-9D06D38576C3}', // Client Socket
                            'info'          => 'Dyson ' . $product_type . ' (#' . $serial . ')',
                            'configuration' => [
                                'Port' => 1883
                            ],
                        ]
                    ],
                ];
                $entries[] = $entry;
                $this->SendDebug(__FUNCTION__, 'instanceID=' . $instanceID . ', entry=' . $this->MaskDebug($entry, [$local_password]), 0);
            }
        }
        foreach ($instIDs as $instID) {
            $fnd = false;
            foreach ($entries as $entry) {
                if ($entry['instanceID'] == $instID) {
                    $fnd = true;
                    break;
                }
            }
            if ($fnd) {
                continue;
            }

            if (IPS_GetProperty($instID, 'user') != $user) {
                continue;
            }

            $serial = IPS_GetProperty($instID, 'serial');
            $name = IPS_GetName($instID);
            @$product_type = IPS_GetProperty($instID, 'product_type');

            $entry = [
                'instanceID'     => $instID,
                'name'           => $name,
                'serial'         => $serial,
                'product_type'   => $product_type,
            ];
            $entries[] = $entry;
            $this->SendDebug(__FUNCTION__, 'lost: instanceID=' . $instID . ', entry=' . print_r($entry, true), 0);
        }
        return $entries;
    }

    private function GetFormElements()
    {
        $formElements = $this->GetCommonFormElements('Dyson configurator');

        if ($this->GetStatus() == self::$IS_UPDATEUNCOMPLETED) {
            return $formElements;
        }

        $formElements[] = [
            'type'    => 'CheckBox',
            'name'    => 'module_disable',
            'caption' => 'Disable instance'
        ];

        $formElements[] = [
            'type'    => 'ExpansionPanel',
            'items'   => [
                [
                    'type'    => 'ValidationTextBox',
                    'name'    => 'user',
                    'caption' => 'User'
                ],
                [
                    'type'    => 'ValidationTextBox',
                    'name'    => 'password',
                    'caption' => 'Password'
                ],
                [
                    'type'    => 'Select',
                    'name'    => 'country',
                    'caption' => 'Country',
                    'options' => [
                        [
                            'caption' => $this->Translate('England'),
                            'value'   => 'EN'
                        ],
                        [
                            'caption' => $this->Translate('Germany'),
                            'value'   => 'DE'
                        ],
                        [
                            'caption' => $this->Translate('Austria'),
                            'value'   => 'AT'
                        ],
                        [
                            'caption' => $this->Translate('Switzerland'),
                            'value'   => 'CH'
                        ],
                        [
                            'caption' => $this->Translate('Netherlands'),
                            'value'   => 'NL'
                        ],
                        [
                            'caption' => $this->Translate('France'),
                            'value'   => 'FR'
                        ],
                    ],
                ],
            ],
            'caption' => 'Dyson Account-Details',
        ];

        if (IPS_GetKernelVersion() < 7.0) {
            $formElements[] = [
                'name'    => 'ImportCategoryID',
                'type'    => 'SelectCategory',
                'caption' => 'category for products to be created'
            ];
        }

        $entries = $this->getConfiguratorValues();
        $configurator = [
            'type'    => 'Configurator',
            'name'    => 'Product',
            'caption' => 'Product',

            'rowCount' => count($entries),

            'add'     => false,
            'delete'  => false,
            'columns' => [
                [
                    'caption' => 'Serial',
                    'name'    => 'serial',
                    'width'   => '200px'
                ],
                [
                    'caption' => 'Name',
                    'name'    => 'name',
                    'width'   => 'auto'
                ],
                [
                    'caption' => 'Product type',
                    'name'    => 'product_type',
                    'width'   => '400px'
                ]
            ],
            'values' => $entries
        ];
        $formElements[] = $configurator;

        $formElements = array_merge($formElements, $this->GetLoggingDebugFormElements(true));

        return $formElements;
    }

    private function GetFormActions()
    {
        $formActions = [];

        if ($this->GetStatus() == self::$IS_UPDATEUNCOMPLETED) {
            $formActions[] = $this->GetCompleteUpdateFormAction();

            $formActions[] = $this->GetInformationFormItem();
            $formActions[] = $this->GetReferencesFormAction();

            return $formActions;
        }

        $formActions[] = [
            'type'      => 'ExpansionPanel',
            'caption'   => 'perform login',
            'expanded'  => false,
            'items'     => [
                [
                    'type'    => 'Label',
                    'caption' => 'observe dokumentation',
                ],
                [
                    'type'      => 'RowLayout',
                    'items'     => [
                        [
                            'type'    => 'Label',
                            'caption' => 'Step 1',
                        ],
                        [
                            'type'    => 'Button',
                            'caption' => 'Request code',
                            'onClick' => 'IPS_RequestAction(' . $this->InstanceID . ', "ManualRelogin1", "");',
                        ],
                    ]
                ],
                [
                    'type'      => 'RowLayout',
                    'items'     => [
                        [
                            'type'    => 'Label',
                            'caption' => 'Step 2',
                        ],
                        [
                            'type'    => 'ValidationTextBox',
                            'name'    => 'otpCode',
                            'caption' => 'Code (from mail)'
                        ],
                        [
                            'type'    => 'Button',
                            'caption' => 'Verify login',
                            'onClick' => 'IPS_RequestAction(' . $this->InstanceID . ', "ManualRelogin2", json_encode(["otpCode" => $otpCode]));',
                        ]
                    ]
                ]
            ]
        ];

        $formActions[] = [
            'type'      => 'ExpansionPanel',
            'caption'   => 'Expert area',
            'expanded'  => false,
            'items'     => [
                $this->GetInformationFormItem(),
            ],
        ];

        $formActions[] = $this->GetReferencesFormAction();

        $formActions[] = $this->GetModuleActivityFormAction();

        return $formActions;
    }

    private function LocalRequestAction($ident, $value)
    {
        $r = true;
        switch ($ident) {
            case 'ManualRelogin1':
                $this->ManualRelogin1();
                break;
            case 'ManualRelogin2':
                $this->ManualRelogin2($value);
                break;
            default:
                $r = false;
                break;
        }
        return $r;
    }

    public function RequestAction(string $ident, mixed $value): void
    {
        if ($this->LocalRequestAction($ident, $value)) {
            return;
        }
        if ($this->CommonRequestAction($ident, $value)) {
            return;
        }

        switch ($ident) {
            default:
                $this->SendDebug(__FUNCTION__, 'invalid ident ' . $ident, 0);
                break;
        }
    }

    private function ManualRelogin1(): void
    {
        $this->SendDebug(__FUNCTION__, '', 0);
        $msg = '';
        $ret = $this->doLogin_2fa_1(true, $msg);
        $this->SendDebug(__FUNCTION__, 'ret=' . $this->MaskDebug($ret) . ', msg=' . $msg, 0);
        if ($msg != false) {
            $this->PopupMessage($this->Translate($msg));
        }
    }

    private function ManualRelogin2(string $params): void
    {
        $jparams = @json_decode($params, true);
        $otpCode = $jparams != false ? trim((string) ($jparams['otpCode'] ?? '')) : '';

        $this->SendDebug(__FUNCTION__, 'otpCode ' . ($otpCode != '' ? 'given' : 'missing'), 0);
        $msg = '';
        $ret = $this->doLogin_2fa_2($otpCode, $msg);
        $this->SendDebug(__FUNCTION__, 'ret=' . $this->MaskDebug($ret) . ', msg=' . $msg, 0);
        if ($msg != false) {
            $this->PopupMessage($this->Translate($msg));
        }
    }
}
