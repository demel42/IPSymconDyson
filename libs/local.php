<?php

declare(strict_types=1);

trait DysonLocalLib
{
    public static $IS_NODATA = IS_EBASE + 10;
    public static $IS_UNAUTHORIZED = IS_EBASE + 11;
    public static $IS_SERVERERROR = IS_EBASE + 12;
    public static $IS_HTTPERROR = IS_EBASE + 13;
    public static $IS_INVALIDDATA = IS_EBASE + 14;
    public static $IS_NOPRODUCT = IS_EBASE + 15;
    public static $IS_PRODUCTMISSING = IS_EBASE + 16;
    public static $IS_NOLOGIN = IS_EBASE + 17;
    public static $IS_NOVERIFY = IS_EBASE + 18;

    private function GetFormStatus()
    {
        $formStatus = $this->GetCommonFormStatus();

        $formStatus[] = ['code' => self::$IS_NODATA, 'icon' => 'error', 'caption' => 'Instance is inactive (no data)'];
        $formStatus[] = ['code' => self::$IS_UNAUTHORIZED, 'icon' => 'error', 'caption' => 'Instance is inactive (unauthorized)'];
        $formStatus[] = ['code' => self::$IS_SERVERERROR, 'icon' => 'error', 'caption' => 'Instance is inactive (server error)'];
        $formStatus[] = ['code' => self::$IS_HTTPERROR, 'icon' => 'error', 'caption' => 'Instance is inactive (http error)'];
        $formStatus[] = ['code' => self::$IS_INVALIDDATA, 'icon' => 'error', 'caption' => 'Instance is inactive (invalid data)'];
        $formStatus[] = ['code' => self::$IS_NOPRODUCT, 'icon' => 'error', 'caption' => 'Instance is inactive (no product)'];
        $formStatus[] = ['code' => self::$IS_PRODUCTMISSING, 'icon' => 'error', 'caption' => 'Instance is inactive (product missing)'];
        $formStatus[] = ['code' => self::$IS_NOLOGIN, 'icon' => 'error', 'caption' => 'Instance is inactive (not logged in)'];
        $formStatus[] = ['code' => self::$IS_NOVERIFY, 'icon' => 'error', 'caption' => 'Instance is inactive (login not verified)'];

        return $formStatus;
    }

    public static $STATUS_INVALID = 0;
    public static $STATUS_VALID = 1;
    public static $STATUS_RETRYABLE = 2;

    private function CheckStatus()
    {
        switch ($this->GetStatus()) {
            case IS_ACTIVE:
                $class = self::$STATUS_VALID;
                break;
            case self::$IS_NODATA:
            case self::$IS_UNAUTHORIZED:
            case self::$IS_SERVERERROR:
            case self::$IS_HTTPERROR:
            case self::$IS_INVALIDDATA:
                $class = self::$STATUS_RETRYABLE;
                break;
            default:
                $class = self::$STATUS_INVALID;
                break;
        }

        return $class;
    }

    private function IsDeviceInstance(): bool
    {
        $inst = IPS_GetInstance($this->InstanceID);
        return $inst['ModuleInfo']['ModuleID'] == '{D1A42861-0280-E373-A07E-EC51D3B43951}';
    }

    // Status aus der Kommunikation mit der Dyson-Cloud (Anmeldung, Geräteliste).
    // Eine Geräte-Instanz arbeitet lokal per MQTT und braucht die Cloud nur für "Konfiguration neu laden";
    // ihr Status wird daher nicht verändert (sonst würden die MQTT-Daten verworfen).
    private function SetCloudStatus(int $status): void
    {
        if ($this->IsDeviceInstance()) {
            $this->SendDebug(__FUNCTION__, 'cloud status=' . $status . ', instance status unchanged', 0);
            $this->RepairCloudStatus();
            return;
        }
        $this->SetStatus($status);
    }

    // Geräte-Instanz, die (vor v2.23) einen Status aus der Cloud-Kommunikation erhalten hat, wieder aktivieren
    private function RepairCloudStatus(): void
    {
        if ($this->IsDeviceInstance() == false) {
            return;
        }
        $cloudStatus = [
            self::$IS_NODATA,
            self::$IS_UNAUTHORIZED,
            self::$IS_SERVERERROR,
            self::$IS_HTTPERROR,
            self::$IS_INVALIDDATA,
            self::$IS_NOLOGIN,
            self::$IS_NOVERIFY,
        ];
        $status = $this->GetStatus();
        if (in_array($status, $cloudStatus)) {
            $this->AddModuleActivity('status ' . $status . ' resulted from cloud access, reset to active');
            $this->MaintainStatus(IS_ACTIVE);
        }
    }

    // Definition der eigenen Variablenprofile (für CreateVarProfile() bzw. VarProfile2Presentation())
    private function ModuleVarProfile(string $ident): false|array
    {
        switch ($ident) {
            case 'Dyson.AirflowDirection':
                $associations = [
                    ['Wert' => false, 'Name' => $this->Translate('Back'), 'Farbe' => -1],
                    ['Wert' => true, 'Name' => $this->Translate('Front'), 'Farbe' => -1],
                ];
                $def = [
                    'varType'      => VARIABLETYPE_BOOLEAN,
                    'suffix'       => '',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 0,
                    'icon'         => '',
                    'associations' => $associations,
                ];
                break;
            case 'Dyson.AirflowDistribution':
                $associations = [
                    ['Wert' => false, 'Name' => $this->Translate('Indirect'), 'Farbe' => -1],
                    ['Wert' => true, 'Name' => $this->Translate('Direct'), 'Farbe' => -1],
                ];
                $def = [
                    'varType'      => VARIABLETYPE_BOOLEAN,
                    'suffix'       => '',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 0,
                    'icon'         => '',
                    'associations' => $associations,
                ];
                break;
            case 'Dyson.Wifi':
                $associations = [];
                $def = [
                    'varType'      => VARIABLETYPE_INTEGER,
                    'suffix'       => ' dBm',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 0,
                    'icon'         => 'Intensity',
                    'associations' => $associations,
                ];
                break;
            case 'Dyson.PM25':
                $associations = [
                    ['Wert' => 0, 'Name' => '%d', 'Farbe' => 0x228B22],
                    ['Wert' => 36, 'Name' => '%d', 'Farbe' => 0xFFA500],
                    ['Wert' => 54, 'Name' => '%d', 'Farbe' => 0xFF4500],
                    ['Wert' => 71, 'Name' => '%d', 'Farbe' => 0xFF0000],
                    ['Wert' => 151, 'Name' => '%d', 'Farbe' => 0xFF00FF],
                    ['Wert' => 251, 'Name' => '%d', 'Farbe' => 0xA020F0],
                ];
                $def = [
                    'varType'      => VARIABLETYPE_INTEGER,
                    'suffix'       => ' µg/m³',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 0,
                    'icon'         => 'Snow',
                    'associations' => $associations,
                ];
                break;
            case 'Dyson.PM10':
                $associations = [
                    ['Wert' => 0, 'Name' => '%d', 'Farbe' => 0x228B22],
                    ['Wert' => 51, 'Name' => '%d', 'Farbe' => 0xFFA500],
                    ['Wert' => 76, 'Name' => '%d', 'Farbe' => 0xFF4500],
                    ['Wert' => 101, 'Name' => '%d', 'Farbe' => 0xFF0000],
                    ['Wert' => 351, 'Name' => '%d', 'Farbe' => 0xFF00FF],
                    ['Wert' => 421, 'Name' => '%d', 'Farbe' => 0xA020F0],
                ];
                $def = [
                    'varType'      => VARIABLETYPE_INTEGER,
                    'suffix'       => ' µg/m³',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 0,
                    'icon'         => 'Snow',
                    'associations' => $associations,
                ];
                break;
            case 'Dyson.VOC':
                $associations = [
                    ['Wert' => 0, 'Name' => '%d', 'Farbe' => 0x228B22],
                    ['Wert' => 4, 'Name' => '%d', 'Farbe' => 0xFFA500],
                    ['Wert' => 7, 'Name' => '%d', 'Farbe' => 0xFF4500],
                    ['Wert' => 9, 'Name' => '%d', 'Farbe' => 0xFF0000],
                ];
                $def = [
                    'varType'      => VARIABLETYPE_INTEGER,
                    'suffix'       => '',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 0,
                    'icon'         => 'Gauge',
                    'associations' => $associations,
                ];
                break;
            case 'Dyson.NOx':
                $associations = [
                    ['Wert' => 0, 'Name' => '%d', 'Farbe' => 0x228B22],
                    ['Wert' => 4, 'Name' => '%d', 'Farbe' => 0xFFA500],
                    ['Wert' => 7, 'Name' => '%d', 'Farbe' => 0xFF4500],
                    ['Wert' => 9, 'Name' => '%d', 'Farbe' => 0xFF0000],
                ];
                $def = [
                    'varType'      => VARIABLETYPE_INTEGER,
                    'suffix'       => '',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 0,
                    'icon'         => 'Gauge',
                    'associations' => $associations,
                ];
                break;
            case 'Dyson.DustIndex':
                $associations = [
                    ['Wert' => 0, 'Name' => '%d', 'Farbe' => 0x228B22],
                    ['Wert' => 2, 'Name' => '%d', 'Farbe' => 0xFFA500],
                    ['Wert' => 4, 'Name' => '%d', 'Farbe' => 0xFF4500],
                    ['Wert' => 7, 'Name' => '%d', 'Farbe' => 0xFF0000],
                    ['Wert' => 9, 'Name' => '%d', 'Farbe' => 0xFF00FF],
                ];
                $def = [
                    'varType'      => VARIABLETYPE_INTEGER,
                    'suffix'       => '',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 0,
                    'icon'         => 'Gauge',
                    'associations' => $associations,
                ];
                break;
            case 'Dyson.VOCIndex':
                $associations = [
                    ['Wert' => 0, 'Name' => '%d', 'Farbe' => 0x228B22],
                    ['Wert' => 3, 'Name' => '%d', 'Farbe' => 0xFFA500],
                    ['Wert' => 6, 'Name' => '%d', 'Farbe' => 0xFF4500],
                    ['Wert' => 8, 'Name' => '%d', 'Farbe' => 0xFF0000],
                ];
                $def = [
                    'varType'      => VARIABLETYPE_INTEGER,
                    'suffix'       => '',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 0,
                    'icon'         => 'Gauge',
                    'associations' => $associations,
                ];
                break;
            case 'Dyson.Hours':
                $associations = [];
                $def = [
                    'varType'      => VARIABLETYPE_INTEGER,
                    'suffix'       => ' h',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 0,
                    'icon'         => 'Clock',
                    'associations' => $associations,
                ];
                break;
            case 'Dyson.SleepTimer':
                $associations = [
                    ['Wert' => 0, 'Name' => $this->Translate('Off'), 'Farbe' => -1],
                    ['Wert' => 1, 'Name' => '%d', 'Farbe' => -1],
                ];
                $def = [
                    'varType'      => VARIABLETYPE_INTEGER,
                    'suffix'       => '',
                    'min'          => 0,
                    'max'          => 539,
                    'stepSize'     => 1,
                    'digits'       => 0,
                    'icon'         => '',
                    'associations' => $associations,
                ];
                break;
            case 'Dyson.AirflowRate':
                $associations = [
                    ['Wert' => -1, 'Name' => $this->Translate('Auto'), 'Farbe' => -1],
                    ['Wert' => 0, 'Name' => $this->Translate('Off'), 'Farbe' => -1],
                    ['Wert' => 1, 'Name' => '1', 'Farbe' => -1],
                    ['Wert' => 2, 'Name' => '2', 'Farbe' => -1],
                    ['Wert' => 3, 'Name' => '3', 'Farbe' => -1],
                    ['Wert' => 4, 'Name' => '4', 'Farbe' => -1],
                    ['Wert' => 5, 'Name' => '5', 'Farbe' => -1],
                    ['Wert' => 6, 'Name' => '6', 'Farbe' => -1],
                    ['Wert' => 7, 'Name' => '7', 'Farbe' => -1],
                    ['Wert' => 8, 'Name' => '8', 'Farbe' => -1],
                    ['Wert' => 9, 'Name' => '9', 'Farbe' => -1],
                    ['Wert' => 10, 'Name' => '10', 'Farbe' => -1],
                ];
                $def = [
                    'varType'      => VARIABLETYPE_INTEGER,
                    'suffix'       => '',
                    'min'          => 0,
                    'max'          => 9,
                    'stepSize'     => 0,
                    'digits'       => 0,
                    'icon'         => '',
                    'associations' => $associations,
                ];
                break;
            case 'Dyson.RotationAngle':
                $associations = [
                    ['Wert' =>  45, 'Name' => '45', 'Farbe' => -1],
                    ['Wert' => 90, 'Name' => '90', 'Farbe' => -1],
                    ['Wert' => 180, 'Name' => '180', 'Farbe' => -1],
                    ['Wert' => 350, 'Name' => '350', 'Farbe' => -1],
                ];
                $def = [
                    'varType'      => VARIABLETYPE_INTEGER,
                    'suffix'       => '°',
                    'min'          => 0,
                    'max'          => 9,
                    'stepSize'     => 0,
                    'digits'       => 0,
                    'icon'         => '',
                    'associations' => $associations,
                ];
                break;
            case 'Dyson.RotationMode2':
                $associations = [
                    ['Wert' =>   0, 'Name' => $this->Translate('Off'), 'Farbe' => -1],
                    ['Wert' => 45, 'Name' => '45°', 'Farbe' => -1],
                    ['Wert' => 90, 'Name' => '90°', 'Farbe' => -1],
                    ['Wert' => 360, 'Name' => $this->Translate('Breeze'), 'Farbe' => -1],
                ];
                $def = [
                    'varType'      => VARIABLETYPE_INTEGER,
                    'suffix'       => '',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 0,
                    'icon'         => '',
                    'associations' => $associations,
                ];
                break;
            case 'Dyson.RotationStart':
                $associations = [];
                $def = [
                    'varType'      => VARIABLETYPE_INTEGER,
                    'suffix'       => '°',
                    'min'          => 0,
                    'max'          => 359,
                    'stepSize'     => 1,
                    'digits'       => 0,
                    'icon'         => '',
                    'associations' => $associations,
                ];
                break;
            case 'Dyson.Percent':
                $associations = [];
                $def = [
                    'varType'      => VARIABLETYPE_INTEGER,
                    'suffix'       => ' %',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 0,
                    'icon'         => '',
                    'associations' => $associations,
                ];
                break;
            case 'Dyson.AQT':
                $associations = [
                    ['Wert' => 1, 'Name' => $this->Translate('High'), 'Farbe' => -1],
                    ['Wert' => 3, 'Name' => $this->Translate('Average'), 'Farbe' => -1],
                    ['Wert' => 4, 'Name' => $this->Translate('Low'), 'Farbe' => -1],
                ];
                $def = [
                    'varType'      => VARIABLETYPE_INTEGER,
                    'suffix'       => '',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 0,
                    'icon'         => 'Flag',
                    'associations' => $associations,
                ];
                break;
            case 'Dyson.Temperature':
                $associations = [
                    ['Wert' => -273.15, 'Name' => '-', 'Farbe' => -1],
                    ['Wert' => -272, 'Name' => '%.0f °C', 'Farbe' => -1],
                ];
                $def = [
                    'varType'      => VARIABLETYPE_FLOAT,
                    'suffix'       => '',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 0,
                    'icon'         => 'Temperature',
                    'associations' => $associations,
                ];
                break;
            case 'Dyson.HeatingTemperature':
                $associations = [];
                $def = [
                    'varType'      => VARIABLETYPE_FLOAT,
                    'suffix'       => ' °C',
                    'min'          => 1,
                    'max'          => 37,
                    'stepSize'     => 1,
                    'digits'       => 0,
                    'icon'         => 'Temperature',
                    'associations' => $associations,
                ];
                break;
            case 'Dyson.Humidity':
                $associations = [
                    ['Wert' => 0, 'Name' => '-', 'Farbe' => -1],
                    ['Wert' => 1, 'Name' => '%.0f %%', 'Farbe' => -1],
                ];
                $def = [
                    'varType'      => VARIABLETYPE_FLOAT,
                    'suffix'       => '',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 0,
                    'icon'         => 'Drops',
                    'associations' => $associations,
                ];
                break;
            case 'Dyson.Humidify':
                $associations = [
                    ['Wert' => 30, 'Name' => '30', 'Farbe' => -1],
                    ['Wert' => 40, 'Name' => '40', 'Farbe' => -1],
                    ['Wert' => 50, 'Name' => '50', 'Farbe' => -1],
                    ['Wert' => 60, 'Name' => '60', 'Farbe' => -1],
                    ['Wert' => 70, 'Name' => '70', 'Farbe' => -1],
                ];
                $def = [
                    'varType'      => VARIABLETYPE_FLOAT,
                    'suffix'       => ' %',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 0,
                    'icon'         => 'Drops',
                    'associations' => $associations,
                ];
                break;
            case 'Dyson.HCHO':
                $associations = [];
                $def = [
                    'varType'      => VARIABLETYPE_FLOAT,
                    'suffix'       => ' mg/m³',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 2,
                    'icon'         => '',
                    'associations' => $associations,
                ];
                break;
            default:
                $def = false;
                break;
        }
        return $def;
    }

    // Namen der eigenen (statischen) Variablenprofile
    private function ModuleVarProfileNames(): array
    {
        return [
            'Dyson.AirflowDirection',
            'Dyson.AirflowDistribution',
            'Dyson.Wifi',
            'Dyson.PM25',
            'Dyson.PM10',
            'Dyson.VOC',
            'Dyson.NOx',
            'Dyson.DustIndex',
            'Dyson.VOCIndex',
            'Dyson.Hours',
            'Dyson.SleepTimer',
            'Dyson.AirflowRate',
            'Dyson.RotationAngle',
            'Dyson.RotationMode2',
            'Dyson.RotationStart',
            'Dyson.Percent',
            'Dyson.AQT',
            'Dyson.Temperature',
            'Dyson.HeatingTemperature',
            'Dyson.Humidity',
            'Dyson.Humidify',
            'Dyson.HCHO',
        ];
    }

    private function InstallVarProfiles(bool $reInstall = false): void
    {
        if ($reInstall) {
            $this->SendDebug(__FUNCTION__, 'reInstall=' . $this->bool2str($reInstall), 0);
        }

        $idents = $this->ModuleVarProfileNames();
        foreach ($idents as $ident) {
            $def = $this->ModuleVarProfile($ident);
            $this->CreateVarProfile($ident, $def['varType'], $def['suffix'], $def['min'], $def['max'], $def['stepSize'], $def['digits'], $def['icon'], $def['associations'], $reInstall);
        }
    }

    // Darstellung statt Variablenprofil (aufgerufen von CommonMaintainVariable(), nur wenn Darstellungen gewählt sind)
    private function ModuleMaintainVariable(string $ident, string $profile, bool $withAction)
    {
        // Ein/Aus des Geräts: Schalter mit Ventilator-Symbol und blauem Leuchten (statt der Vorgabe für ~Switch)
        if ($ident == 'Power' && $withAction) {
            return [
                'PRESENTATION'   => VARIABLE_PRESENTATION_SWITCH,
                'ICON_TRUE'      => 'fan-table',
                'GLOW_COLOR'     => 0xA7C6FF,
                'GLOW_INTENSITY' => 50,
            ];
        }

        $def = $this->ModuleVarProfile($profile);
        if ($def == false) {
            return null;
        }
        return $this->VarProfile2Presentation($def, $withAction);
    }

    private static $api_host = 'appapi.cp.dyson.com';
    private static $user_agent = 'android client'; // 'DysonLink/32531 CFNetwork/1240.0.4 Darwin/20.5.0';

    private function getDeviceList(&$msg = null)
    {
        $msg = '';
        $this->RepairCloudStatus();

        if ($this->CheckStatus() == self::$STATUS_INVALID) {
            $this->SendDebug(__FUNCTION__, 'status=' . $this->GetStatusText(), 0);
            return false;
        }

        $auth = $this->doLogin_2fa_1(false, $msg);
        if ($auth == false) {
            $this->SendDebug(__FUNCTION__, 'doLogin_2fa_1() failed', 0);
            return false;
        }
        $jdata = @json_decode((string) $auth, true);
        $token = is_array($jdata) ? (string) $this->GetArrayElem($jdata, 'token', '') : '';
        if ($token == '') {
            $this->SendDebug(__FUNCTION__, 'doLogin_2fa_1() returned no token', 0);
            if ($msg == '') {
                $msg = 'Not logged in, please log in first';
            }
            return false;
        }

        $url = 'https://' . self::$api_host . '/v3/manifest';

        $headers = [
            'User-Agent: ' . self::$user_agent,
            'Accept: */*',
            'Authorization: Bearer ' . $token,
        ];

        $this->SendDebug(__FUNCTION__, 'http-get: url=' . $url, 0);
        $time_start = microtime(true);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'GET');
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        $this->SetCurlTlsOptions($ch);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        $cdata = curl_exec($ch);
        $cerrno = curl_errno($ch);
        $cerror = $cerrno ? curl_error($ch) : '';
        $this->CheckCurlTlsError($cerrno, $cerror);
        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if (IPS_GetKernelVersion() < 8.5) {
            curl_close($ch);
        }

        $duration = round(microtime(true) - $time_start, 2);
        $this->SendDebug(__FUNCTION__, ' => errno=' . $cerrno . ', httpcode=' . $httpcode . ', duration=' . $duration . 's', 0);

        $statuscode = 0;
        $err = '';
        $jdata = false;
        if ($cerrno) {
            $statuscode = self::$IS_SERVERERROR;
            $err = 'got curl-errno ' . $cerrno . ' (' . $cerror . ')';
        } elseif ($httpcode != 200 && $httpcode != 201) {
            if ($httpcode == 401) {
                $statuscode = self::$IS_UNAUTHORIZED;
                $err = 'got http-code ' . $httpcode . ' (unauthorized)';
            } elseif ($httpcode >= 500 && $httpcode <= 599) {
                $statuscode = self::$IS_SERVERERROR;
                $err = 'got http-code ' . $httpcode . ' (server error)';
            } else {
                $statuscode = self::$IS_HTTPERROR;
                $err = 'got http-code ' . $httpcode;
            }
        } elseif ($cdata == '') {
            $statuscode = self::$IS_INVALIDDATA;
            $err = 'no data';
        } else {
            $jdata = @json_decode((string) $cdata, true);
            if (is_array($jdata) == false) {
                $statuscode = self::$IS_INVALIDDATA;
                $err = 'malformed response';
            }
        }

        if ($statuscode) {
            if ($statuscode == self::$IS_UNAUTHORIZED) {
                $this->AddModuleActivity('device list: access denied (http ' . $httpcode . '), login required');
                $msg = 'Access denied, please log in again';
            }
            $this->LogMessage('url=' . $url . ' => statuscode=' . $statuscode . ', err=' . $err, KL_WARNING);
            $this->SendDebug(__FUNCTION__, ' => statuscode=' . $statuscode . ', err=' . $err, 0);
            $this->SetCloudStatus($statuscode);
            return false;
        }

        return $jdata;
    }

    // Zertifikatsprüfung gegen das CA-Bundle von IP-Symcon (php.ini: curl.cainfo); mit der Property "ssl_verify" = false
    // (nur per IPS_SetProperty(), nicht im Formular) gilt das frühere Verhalten ohne Prüfung
    private function SetCurlTlsOptions($ch): void
    {
        $ssl_verify = $this->ReadPropertyBoolean('ssl_verify');
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $ssl_verify);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $ssl_verify ? 2 : 0);
        if ($ssl_verify == false) {
            $this->SendDebug(__FUNCTION__, 'certificate verification is disabled (property "ssl_verify")', 0);
        }
    }

    private function CheckCurlTlsError($cerrno, $cerror): void
    {
        // 58: SSL_CERTPROBLEM, 60: PEER_FAILED_VERIFICATION (SSL_CACERT), 77: SSL_CACERT_BADFILE
        if (in_array($cerrno, [58, 60, 77]) == false) {
            return;
        }
        $s = 'certificate verification failed (curl-errno ' . $cerrno . ': ' . $cerror . '); can be disabled by setting property "ssl_verify" to false';
        $this->AddModuleActivity($s);
        $this->LogMessage($s, KL_WARNING);
    }

    private function getDevice($serial, &$msg = null)
    {
        $devices = $this->getDeviceList($msg);
        if (is_array($devices)) {
            foreach ($devices as $device) {
                if (($device['serialNumber'] ?? '') == $serial) {
                    return $device;
                }
            }
            $msg = 'Device not found in Dyson account';
        }
        return false;
    }

    // Debug-Ausgaben ohne Dyson-Passwort, Token, Einmal-Code und (verschlüsselte) lokale MQTT-Zugangsdaten
    private function MaskDebug($str, array $secrets = [])
    {
        $password = $this->ReadPropertyString('password');
        if ($password != '') {
            $secrets[] = $password;
        }
        return $this->MaskSecrets($str, $secrets, ['otpCode', 'localBrokerCredentials']);
    }

    private function decryptPassword($encrypted_password)
    {
        $pwHash = false;

        $key = pack(
            'c*',
            0x01,
            0x02,
            0x03,
            0x04,
            0x05,
            0x06,
            0x07,
            0x08,
            0x09,
            0x0a,
            0x0b,
            0x0c,
            0x0d,
            0x0e,
            0x0f,
            0x10,
            0x11,
            0x12,
            0x13,
            0x14,
            0x15,
            0x16,
            0x17,
            0x18,
            0x19,
            0x1a,
            0x1b,
            0x1c,
            0x1d,
            0x1e,
            0x1f,
            0x20
        );
        $iv = pack(
            'c*',
            0x00,
            0x00,
            0x00,
            0x00,
            0x00,
            0x00,
            0x00,
            0x00,
            0x00,
            0x00,
            0x00,
            0x00,
            0x00,
            0x00,
            0x00,
            0x00
        );

        $pw = base64_decode($encrypted_password);
        $data = openssl_decrypt($pw, 'AES-256-CBC', $key, OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING, $iv);
        if ($data != false) {
            $data = mb_convert_encoding($data, 'ISO-8859-1', 'UTF-8');

            // unpad
            $pad = ord(substr($data, strlen($data) - 1, 1));
            $data = substr($data, 0, -$pad);

            $jdata = @json_decode($data, true);
            if ($jdata != false && isset($jdata['apPasswordHash'])) {
                $pwHash = $jdata['apPasswordHash'];
            }
        }
        return $pwHash;
    }

    private function do_HttpRequest($func, $params, $header, $postdata, $mode, &$cdata, &$cerrno, &$cerror, &$httpcode): void
    {
        $url = 'https://' . self::$api_host . $func;

        if ($params != '') {
            $n = 0;
            foreach ($params as $param => $value) {
                $url .= ($n++ ? '&' : '?') . $param . '=' . rawurlencode($value);
            }
        }

        $time_start = microtime(true);

        $this->SendDebug(__FUNCTION__, 'http-' . $mode, 0);
        $this->SendDebug(__FUNCTION__, '... url=' . $this->MaskDebug($url), 0);
        $this->SendDebug(__FUNCTION__, '... header=' . $this->MaskDebug($header), 0);

        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
        switch ($mode) {
            case 'GET':
                break;
            case 'POST':
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postdata));
                $this->SendDebug(__FUNCTION__, '... postdata=' . $this->MaskDebug($postdata), 0);
                break;
            default:
                break;
        }
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        $this->SetCurlTlsOptions($ch);

        $cdata = curl_exec($ch);
        $cerrno = curl_errno($ch);
        $cerror = $cerrno ? curl_error($ch) : '';
        $this->CheckCurlTlsError($cerrno, $cerror);
        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if (IPS_GetKernelVersion() < 8.5) {
            curl_close($ch);
        }

        $duration = round(microtime(true) - $time_start, 2);
        $this->SendDebug(__FUNCTION__, ' => errno=' . $cerrno . ', httpcode=' . $httpcode . ', duration=' . $duration . 's', 0);
        $this->SendDebug(__FUNCTION__, ' => cdata=' . $this->MaskDebug($cdata), 0);
    }

    private function doLogin_2fa_1($force, &$msg)
    {
        if ($force == false) {
            $auth = $this->ReadAttributeString('Auth');
            $this->SendDebug(__FUNCTION__, 'read Attribute("Auth")=' . $this->MaskDebug($auth), 0);
            $jdata = @json_decode($auth, true);
            if ($jdata != false) {
                $token = $this->GetArrayElem($jdata, 'token', '');
                if ($token != false) {
                    $tstamp = $this->GetArrayElem($jdata, 'tstamp', 0);
                    $this->SendDebug(__FUNCTION__, 'old token from ' . date('d.m.Y H:i:s', $tstamp), 0);
                    return $auth;
                }
                $lastLogin = $this->GetArrayElem($jdata, 'lastLogin', 0);
                if ($lastLogin > 0) {
                    $now = time();
                    $dif = $now - $lastLogin;
                    $this->SendDebug(__FUNCTION__, 'lastLogin=' . date('H:i:s', $lastLogin) . ', now=' . date('H:i:s', $now) . ', dif=' . $dif, 0);
                    if ($lastLogin + 300 > time()) {
                        $this->SendDebug(__FUNCTION__, 'try not to login, last attempt was ' . date('H:i:s', $lastLogin) . ' (< 5m ago)', 0);
                        return false;
                    }
                }
            }
        }

        if ($force == false && $this->IsDeviceInstance()) {
            $this->SendDebug(__FUNCTION__, 'no token, automatic login is only done by the configurator', 0);
            return false;
        }

        $this->AddModuleActivity('login step 1 (' . ($force ? 'manual' : 'automatic, no token') . ')');

        $user = $this->ReadPropertyString('user');
        $password = $this->ReadPropertyString('password');
        $country = strtoupper($this->ReadPropertyString('country'));

        $func = '/v1/provisioningservice/application/Android/version';

        $headers = [
            'User-Agent: ' . self::$user_agent,
            'Accept: */*',
        ];

        $this->do_HttpRequest($func, false, $headers, false, 'GET', $cdata, $cerrno, $cerror, $httpcode);

        $statuscode = 0;
        $err = '';
        $msg = '';
        if ($cerrno) {
            $statuscode = self::$IS_SERVERERROR;
            $err = 'got curl-errno ' . $cerrno . ' (' . $cerror . ')';
        } elseif ($httpcode != 200) {
            if ($httpcode == 401) {
                $statuscode = self::$IS_UNAUTHORIZED;
                $err = 'got http-code ' . $httpcode . ' (unauthorized)';
            } elseif ($httpcode == 403) {
                $statuscode = self::$IS_UNAUTHORIZED;
                $err = 'got http-code ' . $httpcode . ' (forbidden)';
            } elseif ($httpcode == 429) {
                $statuscode = self::$IS_UNAUTHORIZED;
                $err = 'got http-code ' . $httpcode . ' (too many requests)';
            } elseif ($httpcode >= 500 && $httpcode <= 599) {
                $statuscode = self::$IS_SERVERERROR;
                $err = 'got http-code ' . $httpcode . ' (server error)';
            } else {
                $statuscode = self::$IS_HTTPERROR;
                $err = 'got http-code ' . $httpcode;
            }
            if ($cdata != '') {
                $jdata = @json_decode((string) $cdata, true);
                if ($jdata != false && isset($jdata['Message'])) {
                    $msg = $jdata['Message'];
                }
            }
        }

        if ($statuscode != 0) {
            $this->SendDebug(__FUNCTION__, ' => statuscode=' . $statuscode . ', err=' . $err . ', msg=' . $msg, 0);
            $this->SetCloudStatus($statuscode);
            if ($msg == '') {
                $msg = 'Login failed (initialize)';
            }
            $this->AddModuleActivity('login step 1 failed (initialize): ' . $err);
            return false;
        }

        $authData = [
            'lastLogin' => time(),
        ];

        $func = '/v3/userregistration/email/userstatus';

        $params = [
            'country' => $country
        ];

        $headers = [
            'User-Agent: ' . self::$user_agent,
            'Accept: */*',
            'Content-Type: application/json',
        ];

        $postdata = [
            'Email'    => $user
        ];

        $this->do_HttpRequest($func, $params, $headers, $postdata, 'POST', $cdata, $cerrno, $cerror, $httpcode);

        $statuscode = 0;
        $err = '';
        $msg = '';
        if ($cerrno) {
            $statuscode = self::$IS_SERVERERROR;
            $err = 'got curl-errno ' . $cerrno . ' (' . $cerror . ')';
        } elseif ($httpcode != 200) {
            if ($httpcode == 401) {
                $statuscode = self::$IS_UNAUTHORIZED;
                $err = 'got http-code ' . $httpcode . ' (unauthorized)';
            } elseif ($httpcode == 403) {
                $statuscode = self::$IS_UNAUTHORIZED;
                $err = 'got http-code ' . $httpcode . ' (forbidden)';
            } elseif ($httpcode == 429) {
                $statuscode = self::$IS_UNAUTHORIZED;
                $err = 'got http-code ' . $httpcode . ' (too many requests)';
            } elseif ($httpcode >= 500 && $httpcode <= 599) {
                $statuscode = self::$IS_SERVERERROR;
                $err = 'got http-code ' . $httpcode . ' (server error)';
            } else {
                $statuscode = self::$IS_HTTPERROR;
                $err = 'got http-code ' . $httpcode;
            }
            if ($cdata != '') {
                $jdata = @json_decode((string) $cdata, true);
                if ($jdata != false && isset($jdata['Message'])) {
                    $msg = $jdata['Message'];
                }
            }
        } elseif ($cdata == '') {
            $statuscode = self::$IS_INVALIDDATA;
            $err = 'no data';
        } else {
            $jdata = @json_decode((string) $cdata, true);
            if ($jdata == false) {
                $statuscode = self::$IS_INVALIDDATA;
                $err = 'malformed response';
            } else {
                if (isset($jdata['accountStatus']) == false) {
                    $statuscode = self::$IS_INVALIDDATA;
                    $err = 'malformed response';
                } else {
                    if ($jdata['accountStatus'] != 'ACTIVE') {
                        $statuscode = self::$IS_INVALIDDATA;
                        $err = 'accountStatus=' . $jdata['accountStatus'];
                    }
                    // result.data.authenticationMethod === 'EMAIL_PWD_2FA'
                }
            }
        }

        $auth = json_encode($authData);
        $this->SendDebug(__FUNCTION__, 'write Attribute("Auth")=' . $this->MaskDebug($auth), 0);
        $this->WriteAttributeString('Auth', $auth);

        if ($statuscode != 0) {
            $this->SendDebug(__FUNCTION__, ' => statuscode=' . $statuscode . ', err=' . $err . ', msg=' . $msg, 0);
            $this->SetCloudStatus($statuscode);
            if ($msg == '') {
                $msg = 'Login failed (userstatus)';
            }
            $this->AddModuleActivity('login step 1 failed (userstatus): ' . $err);
            return false;
        }

        IPS_Sleep(250);

        $func = '/v3/userregistration/email/auth';

        $country2locale = [
            'EN' => 'en-GB',
            'DE' => 'de-DE',
            'AT' => 'de-AT',
            'CH' => 'de-CH',
            'NL' => 'nl-NL',
            'FR' => 'fr-FR',
        ];

        $params = [
            'country' => $country,
            'culture' => $country2locale[$country] ?? 'en-US'
        ];

        $postdata = [
            'Email'    => $user,
            'Password' => $password
        ];

        $this->do_HttpRequest($func, $params, $headers, $postdata, 'POST', $cdata, $cerrno, $cerror, $httpcode);

        $statuscode = 0;
        $err = '';
        if ($cerrno) {
            $statuscode = self::$IS_SERVERERROR;
            $err = 'got curl-errno ' . $cerrno . ' (' . $cerror . ')';
        } elseif ($httpcode != 200) {
            if ($httpcode == 401) {
                $statuscode = self::$IS_UNAUTHORIZED;
                $err = 'got http-code ' . $httpcode . ' (unauthorized)';
            } elseif ($httpcode == 403) {
                $statuscode = self::$IS_UNAUTHORIZED;
                $err = 'got http-code ' . $httpcode . ' (forbidden)';
            } elseif ($httpcode == 429) {
                $statuscode = self::$IS_UNAUTHORIZED;
                $err = 'got http-code ' . $httpcode . ' (too many requests)';
            } elseif ($httpcode >= 500 && $httpcode <= 599) {
                $statuscode = self::$IS_SERVERERROR;
                $err = 'got http-code ' . $httpcode . ' (server error)';
            } else {
                $statuscode = self::$IS_HTTPERROR;
                $err = 'got http-code ' . $httpcode;
            }
            if ($cdata != '') {
                $jdata = @json_decode((string) $cdata, true);
                if ($jdata != false && isset($jdata['Message'])) {
                    $msg = $jdata['Message'];
                }
            }
        } elseif ($cdata == '') {
            $statuscode = self::$IS_INVALIDDATA;
            $err = 'no data';
        } else {
            $jdata = @json_decode((string) $cdata, true);
            if ($jdata == false) {
                $statuscode = self::$IS_INVALIDDATA;
                $err = 'malformed response';
            } else {
                if (isset($jdata['challengeId']) == false) {
                    $statuscode = self::$IS_INVALIDDATA;
                    $err = 'malformed response';
                } else {
                    $authData['challengeId'] = $jdata['challengeId'];
                    $msg = 'Check mailbox for mail with code';
                }
            }
        }

        $auth = json_encode($authData);
        $this->SendDebug(__FUNCTION__, 'write Attribute("Auth")=' . $this->MaskDebug($auth), 0);
        $this->WriteAttributeString('Auth', $auth);

        if ($statuscode != 0) {
            $this->SendDebug(__FUNCTION__, ' => statuscode=' . $statuscode . ', err=' . $err . ', msg=' . $msg, 0);
            $this->SetCloudStatus($statuscode);
            if ($msg == '') {
                $msg = 'Login failed (auth)';
            }
            $this->AddModuleActivity('login step 1 failed (auth): ' . $err);
            return false;
        }

        $this->SetCloudStatus(self::$IS_NOVERIFY);
        $this->AddModuleActivity('login step 1 succeeded, waiting for code from mail');
        return $auth;
    }

    private function doLogin_2fa_2($otpCode, &$msg)
    {
        if ($otpCode == '') {
            $this->SendDebug(__FUNCTION__, 'missing otpCode', 0);
            $msg = 'Code must be specified';
            return false;
        }

        $challengeId = '';
        $auth = $this->ReadAttributeString('Auth');
        $this->SendDebug(__FUNCTION__, 'read Attribute("Auth")=' . $this->MaskDebug($auth), 0);
        $jdata = @json_decode($auth, true);
        if ($jdata != false) {
            $challengeId = (string) $this->GetArrayElem($jdata, 'challengeId', '');
        }
        if ($challengeId == '') {
            $this->SendDebug(__FUNCTION__, 'missing challengeId', 0);
            $msg = 'Login failed (no code requested)';
            return false;
        }

        $user = $this->ReadPropertyString('user');
        $password = $this->ReadPropertyString('password');

        $func = '/v3/userregistration/email/verify';

        $params = '';

        $headers = [
            'User-Agent: ' . self::$user_agent,
            'Accept: */*',
            'Content-Type: application/json',
        ];

        $postdata = [
            'Email'       => $user,
            'Password'    => $password,
            'challengeId' => $challengeId,
            'otpCode'     => $otpCode,
        ];

        $this->do_HttpRequest($func, $params, $headers, $postdata, 'POST', $cdata, $cerrno, $cerror, $httpcode);

        $authData = false;

        $statuscode = 0;
        $err = '';
        $msg = '';
        if ($cerrno) {
            $statuscode = self::$IS_SERVERERROR;
            $err = 'got curl-errno ' . $cerrno . ' (' . $cerror . ')';
        } elseif ($httpcode != 200) {
            if ($httpcode == 401) {
                $statuscode = self::$IS_UNAUTHORIZED;
                $err = 'got http-code ' . $httpcode . ' (unauthorized)';
            } elseif ($httpcode == 403) {
                $statuscode = self::$IS_UNAUTHORIZED;
                $err = 'got http-code ' . $httpcode . ' (forbidden)';
            } elseif ($httpcode == 429) {
                $statuscode = self::$IS_UNAUTHORIZED;
                $err = 'got http-code ' . $httpcode . ' (too many requests)';
            } elseif ($httpcode >= 500 && $httpcode <= 599) {
                $statuscode = self::$IS_SERVERERROR;
                $err = 'got http-code ' . $httpcode . ' (server error)';
            } else {
                $statuscode = self::$IS_HTTPERROR;
                $err = 'got http-code ' . $httpcode;
            }
            if ($cdata != '') {
                $jdata = @json_decode((string) $cdata, true);
                if ($jdata != false && isset($jdata['Message'])) {
                    $msg = $jdata['Message'];
                }
            }
        } elseif ($cdata == '') {
            $statuscode = self::$IS_INVALIDDATA;
            $err = 'no data';
        } else {
            $jdata = @json_decode((string) $cdata, true);
            if ($jdata == false) {
                $statuscode = self::$IS_INVALIDDATA;
                $err = 'malformed response';
            } else {
                if (isset($jdata['token']) == false) {
                    $statuscode = self::$IS_INVALIDDATA;
                    $err = 'malformed response';
                } else {
                    $token = $jdata['token'];
                    $this->SendDebug(__FUNCTION__, 'got new token', 0);
                    $authData = [
                        'token'  => $token,
                        'tstamp' => time()
                    ];
                    $msg = 'Login successful';
                }
            }
        }

        if ($authData != false) {
            $auth = json_encode($authData);
            $this->SendDebug(__FUNCTION__, 'write Attribute("Auth")=' . $this->MaskDebug($auth), 0);
            $this->WriteAttributeString('Auth', $auth);
        }

        if ($statuscode != 0) {
            $this->SendDebug(__FUNCTION__, ' => statuscode=' . $statuscode . ', err=' . $err . ', msg=' . $msg, 0);
            $this->SetCloudStatus($statuscode);
            if ($msg == '') {
                $msg = 'Login failed';
            }
            $this->AddModuleActivity('login step 2 failed: ' . $err);
            return false;
        }

        $this->SetCloudStatus(IS_ACTIVE);
        $this->AddModuleActivity('login step 2 succeeded, got token');
        return $auth;
    }
}
