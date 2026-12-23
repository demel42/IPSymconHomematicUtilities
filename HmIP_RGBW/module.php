<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/common.php';
require_once __DIR__ . '/../libs/local.php';

class HmIPRGBW extends IPSModuleStrict
{
    use HomematicUtilities\StubsCommonLib;
    use HomematicUtilitiesLocalLib;

    private $SemaphoreID;
    private $SemaphoreTM;

    private static $ModuleActivityLines = 200;

    public function __construct(int $InstanceID)
    {
        parent::__construct($InstanceID);

        $this->CommonConstruct(__DIR__);
        $this->SemaphoreID = __CLASS__ . '_' . $InstanceID;
        $this->SemaphoreTM = 30 * 1000;
    }

    public function __destruct()
    {
        $this->CommonDestruct();
    }

    public function Create(): void
    {
        parent::Create();

        $this->RegisterPropertyBoolean('module_disable', false);

        $this->RegisterPropertyInteger('chan0_instID', 0);
        $this->RegisterPropertyInteger('chan1_instID', 0);

        $this->RegisterPropertyInteger('wakeup_light_variant', 1);
        $this->RegisterPropertyInteger('wakeup_light_duration', 30);
        $this->RegisterPropertyInteger('wakeup_light_step_delay', 30);
        $this->RegisterPropertyInteger('wakeup_light_min_brightness', 1);
        $this->RegisterPropertyInteger('wakeup_light_max_brightness', 100);

        $this->RegisterAttributeString('wakeup_light_params', json_encode([]));

        $this->RegisterPresentationProperty();

        $this->RegisterAttributeString('UpdateInfo', json_encode([]));
        $this->RegisterAttributeString('ModuleStats', json_encode([]));

        $this->RegisterTimer('TimerWakeUpLight', 0, 'IPS_RequestAction(' . $this->InstanceID . ', "LoopWakeUpLight", "");');

        $this->RegisterMessage(0, IPS_KERNELMESSAGE);
    }

    public function Migrate(string $JSONData): string
    {
        parent::Migrate($JSONData);

        $data = $this->MigrateDecode($JSONData);
        if ($data == false) {
            return '';
        }
        $changed = $this->MigratePresentationProperty($data);
        return $changed ? $this->MigrateEncode($data) : '';
    }

    public function MessageSink(int $timestamp, int $senderID, int $message, array $data): void
    {
        parent::MessageSink($timestamp, $senderID, $message, $data);

        if ($message == IPS_KERNELMESSAGE && $data[0] == KR_READY) {
            if ($this->GetStatus() == IS_ACTIVE) {
                $this->RegisterDeviceMessages();
            }
        }

        if (IPS_GetKernelRunlevel() == KR_READY && $message == VM_UPDATE && $data[1] == true /* changed */) {
            if ($this->GetStatus() != IS_ACTIVE) {
                return;
            }
            if (in_array($senderID, $this->DeviceVariableIDs()) == false) {
                $this->SendDebug(__FUNCTION__, 'ignore VM_UPDATE of foreign variable ' . $senderID, 0);
                return;
            }
            $this->SyncFromDevice();
        }
    }

    // IDs der Geräte-Variablen von Kanal 1, deren Änderung die eigenen Variablen nachführt
    private function DeviceVariableIDs(): array
    {
        $varIDs = [];
        $instID = $this->ReadPropertyInteger('chan1_instID');
        if (IPS_InstanceExists($instID) == false) {
            return $varIDs;
        }
        foreach (['HUE', 'SATURATION', 'LEVEL'] as $ident) {
            @$varID = IPS_GetObjectIDByIdent($ident, $instID);
            if ($varID != false && IPS_VariableExists($varID)) {
                $varIDs[] = $varID;
            }
        }
        return $varIDs;
    }

    private function RegisterDeviceMessages(): void
    {
        foreach ($this->DeviceVariableIDs() as $varID) {
            $this->RegisterMessage($varID, VM_UPDATE);
        }
    }

    private function CheckModuleConfiguration(): array
    {
        $r = [];

        $instID = $this->ReadPropertyInteger('chan0_instID');
        if (IPS_InstanceExists($instID) == false) {
            $this->SendDebug(__FUNCTION__, '"chan0_instID" must be defined', 0);
            $field = $this->Translate('Instance of Channel 0');
            $r[] = $this->TranslateFormat('Field "{$field}" is not configured', ['{$field}' => $field]);
        }
        $instID = $this->ReadPropertyInteger('chan1_instID');
        if (IPS_InstanceExists($instID) == false) {
            $this->SendDebug(__FUNCTION__, '"chan1_instID" must be defined', 0);
            $field = $this->Translate('Instance of Channel 1');
            $r[] = $this->TranslateFormat('Field "{$field}" is not configured', ['{$field}' => $field]);
        }

        return $r;
    }

    public function ApplyChanges(): void
    {
        parent::ApplyChanges();

        // Variablenprofile nur ohne Darstellungen anlegen; vorhandene bleiben erhalten
        if ($this->UsePresentation() == false) {
            $this->InstallVarProfiles(false);
        }

        $propertyNames = [
            'chan0_instID',
            'chan1_instID',
        ];
        $this->MaintainReferences($propertyNames);

        // Anmeldungen (ggfs. noch für ein zuvor konfiguriertes Gerät) entfernen, neu angemeldet wird nur im aktiven Zustand
        $this->UnregisterMessages([VM_UPDATE]);

        if ($this->CheckPrerequisites() != false) {
            $this->MaintainTimer('TimerWakeUpLight', 0);
            $this->WriteAttributeString('wakeup_light_params', json_encode([]));
            $this->MaintainStatus(self::$IS_INVALIDPREREQUISITES);
            return;
        }

        if ($this->CheckUpdate() != false) {
            $this->MaintainTimer('TimerWakeUpLight', 0);
            $this->WriteAttributeString('wakeup_light_params', json_encode([]));
            $this->MaintainStatus(self::$IS_UPDATEUNCOMPLETED);
            return;
        }

        if ($this->CheckConfiguration() != false) {
            $this->MaintainTimer('TimerWakeUpLight', 0);
            $this->WriteAttributeString('wakeup_light_params', json_encode([]));
            $this->MaintainStatus(self::$IS_INVALIDCONFIG);
            return;
        }

        $vpos = 1;

        $this->CommonMaintainVariable('Power', $this->Translate('Power'), VARIABLETYPE_BOOLEAN, '~Switch', $vpos++, true, true);
        $this->MaintainAction('Power', true);
        $this->CommonMaintainVariable('Brightness', $this->Translate('Brightness'), VARIABLETYPE_FLOAT, '~Intensity.1', $vpos++, true, true);
        $this->MaintainAction('Brightness', true);
        $this->CommonMaintainVariable('Color', $this->Translate('Color'), VARIABLETYPE_INTEGER, '~HexColor', $vpos++, true, true);
        $this->MaintainAction('Color', true);
        $this->CommonMaintainVariable('ColorTemp', $this->Translate('Color temperature'), VARIABLETYPE_INTEGER, 'HmIPRGBW.Kelvin', $vpos++, true, true);
        $this->MaintainAction('ColorTemp', true);

        $module_disable = $this->ReadPropertyBoolean('module_disable');
        if ($module_disable) {
            $this->MaintainTimer('TimerWakeUpLight', 0);
            $this->WriteAttributeString('wakeup_light_params', json_encode([]));
            $this->MaintainStatus(IS_INACTIVE);
            return;
        }

        $this->MaintainStatus(IS_ACTIVE);

        if (IPS_GetKernelRunlevel() == KR_READY) {
            $this->RegisterDeviceMessages();
            $this->SyncFromDevice();
        }
    }

    private function GetFormElements()
    {
        $formElements = $this->GetCommonFormElements('HmIP RGBW');

        if ($this->GetStatus() == self::$IS_UPDATEUNCOMPLETED) {
            return $formElements;
        }

        $formElements[] = [
            'type'    => 'CheckBox',
            'name'    => 'module_disable',
            'caption' => 'Disable instance'
        ];

        $formElements[] = [
            'type'         => 'ExpansionPanel',
            'caption'      => 'Homematic instances',
            'expanded'     => true,
            'items'        => [
                [
                    'type'         => 'SelectInstance',
                    'validModules' => ['{EE4A81C6-5C90-4DB7-AD2F-F6BBD521412E}'],
                    'width'        => '50%',
                    'name'         => 'chan1_instID',
                    'caption'      => 'Channel 1'
                ],
                [
                    'type'         => 'SelectInstance',
                    'validModules' => ['{EE4A81C6-5C90-4DB7-AD2F-F6BBD521412E}'],
                    'width'        => '50%',
                    'name'         => 'chan0_instID',
                    'caption'      => 'Channel 0'
                ],
            ],
        ];

        $formElements[] = [
            'type'         => 'ExpansionPanel',
            'caption'      => 'Wakeup light',
            'expanded'     => true,
            'items'        => [
                [
                    'type'     => 'Select',
                    'name'     => 'wakeup_light_variant',
                    'caption'  => 'Variant',
                    'options'  => [
                        [
                            'caption' => '1',
                            'value'   => 1,
                        ],
                        [
                            'caption' => '2',
                            'value'   => 2,
                        ],
                        [
                            'caption' => '3',
                            'value'   => 3,
                        ],
                    ],
                ],
                [
                    'type'    => 'NumberSpinner',
                    'name'    => 'wakeup_light_duration',
                    'minimum' => 1,
                    'maximum' => 60,
                    'suffix'  => 'Minutes',
                    'caption' => 'Duration'
                ],
                [
                    'type'    => 'NumberSpinner',
                    'name'    => 'wakeup_light_step_delay',
                    'minimum' => 1,
                    'maximum' => 60,
                    'suffix'  => 'Seconds',
                    'caption' => 'Step delay'
                ],
                [
                    'type'    => 'NumberSpinner',
                    'name'    => 'wakeup_light_min_brightness',
                    'minimum' => 0,
                    'maximum' => 100,
                    'suffix'  => '%',
                    'caption' => 'Minimum brightness'
                ],
                [
                    'type'    => 'NumberSpinner',
                    'name'    => 'wakeup_light_max_brightness',
                    'minimum' => 0,
                    'maximum' => 100,
                    'suffix'  => '%',
                    'caption' => 'Maximum brightness'
                ],
            ],
        ];

        $formElements[] = $this->GetPresentationFormItem();

        $formElements = array_merge($formElements, $this->GetLoggingDebugFormElements());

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
            'caption'   => 'Expert area',
            'expanded'  => false,
            'items'     => [
                $this->GetInstallVarProfilesFormItem(),
            ],
        ];

        $formActions[] = [
            'type'      => 'ExpansionPanel',
            'caption'   => 'Test area',
            'expanded'  => false,
            'items'     => [
                [
                    'type'    => 'TestCenter',
                ],
            ]
        ];

        $formActions[] = $this->GetReferencesFormAction();
        $formActions[] = $this->GetModuleActivityFormAction();

        return $formActions;
    }

    private function LocalRequestAction($ident, $value)
    {
        $r = true;
        switch ($ident) {
            case 'LoopWakeUpLight':
                $this->LoopWakeUpLight();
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

        if ($this->GetStatus() == IS_INACTIVE) {
            $this->SendDebug(__FUNCTION__, $this->GetStatusText() . ' => skip', 0);
            return;
        }

        $this->SendDebug(__FUNCTION__, 'ident=' . $ident . ', value=' . $value, 0);

        $r = false;
        switch ($ident) {
            case 'Power':
                $r = $this->SetPower((bool) $value);
                $this->SendDebug(__FUNCTION__, $ident . '=' . $value . ' => ret=' . $this->bool2str($r), 0);
                break;
            case 'Brightness':
                $r = $this->SetBrightness((float) $value);
                $this->SendDebug(__FUNCTION__, $ident . '=' . $value . ' => ret=' . $this->bool2str($r), 0);
                break;
            case 'Color':
                $r = $this->SetColor((int) $value);
                $this->SendDebug(__FUNCTION__, $ident . '=' . $value . ' => ret=' . $this->bool2str($r), 0);
                break;
            case 'ColorTemp':
                $r = $this->SetColorTemp((int) $value);
                $this->SendDebug(__FUNCTION__, $ident . '=' . $value . ' => ret=' . $this->bool2str($r), 0);
                break;
            default:
                $this->SendDebug(__FUNCTION__, 'invalid ident ' . $ident, 0);
                break;
        }
        if ($r) {
            $this->SetValue($ident, $value);
        }
    }

    private function RetrieveActiveHSV(): false|array
    {
        $instID = $this->ReadPropertyInteger('chan1_instID');

        @$varID = IPS_GetObjectIDByIdent('HUE', $instID);
        if ($varID == false) {
            $this->SendDebug(__FUNCTION__, 'device-variable "HUE" missing', 0);
            return false;
        }
        $h = GetValue($varID);

        @$varID = IPS_GetObjectIDByIdent('SATURATION', $instID);
        if ($varID == false) {
            $this->SendDebug(__FUNCTION__, 'device-variable "SATURATION" missing', 0);
            return false;
        }
        $s = (int) (GetValue($varID) * 100);

        @$varID = IPS_GetObjectIDByIdent('LEVEL', $instID);
        if ($varID == false) {
            $this->SendDebug(__FUNCTION__, 'device-variable "LEVEL" missing', 0);
            return false;
        }
        $v = (int) (GetValue($varID) * 100);

        return [
            'H' => $h,
            'S' => $s,
            'V' => $v,
        ];
    }

    private function SyncFromDevice(): void
    {
        $hsv = $this->RetrieveActiveHSV();
        if ($hsv == false) {
            return;
        }
        $rgb = $this->HSV2RGB($hsv['H'], $hsv['S'], $hsv['V']);

        $this->SendDebug(__FUNCTION__, 'H=' . $hsv['H'] . ', S=' . $hsv['S'] . ', V=' . $hsv['V'] . ' => R=' . $rgb['R'] . ', G=' . $rgb['G'] . ', B=' . $rgb['B'], 0);

        $l = $hsv['V'] / 100;
        if ($l != $this->GetValue('Brightness')) {
            $this->SetValue('Brightness', $l);
        }
        $p = $l > 0;
        if ($p != $this->GetValue('Power')) {
            $this->SetValue('Power', $p);
        }

        $c = $this->RGB2Val($rgb['R'], $rgb['G'], $rgb['B']);
        if ($c != $this->GetValue('Color')) {
            $this->SetValue('Color', $c);
        }

        $k = $this->RGB2Kelvin($rgb['R'], $rgb['G'], $rgb['B']);
        if ($k !== false && $k != $this->GetValue('ColorTemp')) {
            $this->SetValue('ColorTemp', $k);
        }
    }

    public function SetPower(bool $val): bool
    {
        if ($this->CheckStatus() == self::$STATUS_INVALID) {
            $this->SendDebug(__FUNCTION__, $this->GetStatusText() . ' => skip', 0);
            return false;
        }

        if ($this->InterruptWakeUpLight() == false) {
            return false;
        }

        $level = $val ? 100 : 0;
        return $this->TransmitLevel($level, 0);
    }

    public function SetBrightness(float $val): bool
    {
        if ($val < 0 || $val > 1) {
            $this->SendDebug(__FUNCTION__, 'brightness ' . $val . ' is not between 0..1', 0);
            return false;
        }

        if ($this->CheckStatus() == self::$STATUS_INVALID) {
            $this->SendDebug(__FUNCTION__, $this->GetStatusText() . ' => skip', 0);
            return false;
        }

        if ($this->InterruptWakeUpLight() == false) {
            return false;
        }

        $level = (int) round($val * 100);
        return $this->TransmitLevel($level, 0);
    }

    // bricht einen laufenden Lichtwecker ab; false nur, wenn die Semaphore nicht belegt werden konnte
    private function InterruptWakeUpLight(): bool
    {
        if (IPS_SemaphoreEnter($this->SemaphoreID, $this->SemaphoreTM) == false) {
            $this->SendDebug(__FUNCTION__, 'unable to lock semaphore ' . $this->SemaphoreID, 0);
            return false;
        }

        $paramV = @json_decode((string) $this->ReadAttributeString('wakeup_light_params'), true);
        $step = (int) $this->GetArrayElem($paramV, 'step', 0);
        if ($step > 0) {
            $this->WriteAttributeString('wakeup_light_params', json_encode([]));
            $this->MaintainTimer('TimerWakeUpLight', 0);
        }

        IPS_SemaphoreLeave($this->SemaphoreID);

        if ($step > 0) {
            $this->SendDebug(__FUNCTION__, 'interrupted WakeUpLight', 0);

            $msg = 'interrupted WakeUpLight';
            $this->AddModuleActivity($msg, self::$ModuleActivityLines);
        }

        return true;
    }

    // setzt nur die Helligkeit (0..100 %), Farbe bleibt unverändert
    private function TransmitLevel(int $level, int $ramp_time): bool
    {
        $instID = $this->ReadPropertyInteger('chan1_instID');
        $ident = 'COMBINED_PARAMETER';

        $paramV = [
            'L=' . $level,			// Helligkeit
            'OT=0',					// Einschaltzeit
            'RT=' . $ramp_time,		// Rampenzeit beim Einschalten (sec)
            'RTTOV=0',				// Rampenzeit beim Ausschalten
            'RTTOU=0',				// Einheit von RTTOV (0=sec, 1=min, 3=msec)
        ];
        $paramS = implode(',', $paramV);

        $r = @HM_WriteValueString($instID, $ident, $paramS);
        if ($r == false) {
            $msg = 'HM_WriteValueString(' . $instID . ', \'' . $ident . '\', ' . $paramS . ') failed';
            $this->SendDebug(__FUNCTION__, $msg, 0);
            return false;
        }

        $msg = 'HM_WriteValueString(' . $instID . ', \'' . $ident . '\', ' . $paramS . ') succeeded';
        $this->SendDebug(__FUNCTION__, $msg, 0);
        return true;
    }

    public function SetColor(int $val): bool
    {
        if ($this->CheckStatus() == self::$STATUS_INVALID) {
            $this->SendDebug(__FUNCTION__, $this->GetStatusText() . ' => skip', 0);
            return false;
        }

        $rgb = $this->Val2RGB($val);
        $hsv = $this->RGB2HSV($rgb['R'], $rgb['G'], $rgb['B']);
        $r = $this->TransmitHSV($hsv['V'], $hsv['H'], $hsv['S'], 0);

        return $r;
    }

    public function SetColorTemp(int $val): bool
    {
        if ($this->CheckStatus() == self::$STATUS_INVALID) {
            $this->SendDebug(__FUNCTION__, $this->GetStatusText() . ' => skip', 0);
            return false;
        }

        $instID = $this->ReadPropertyInteger('chan1_instID');
        @$varID = IPS_GetObjectIDByIdent('LEVEL', $instID);
        if ($varID == false) {
            $level = 100;
        } else {
            $level = (int) (GetValue($varID) * 100);
        }

        $hsv = $this->Kelvin2HSV($val, $level);
        $r = $this->TransmitHSV($hsv['V'], $hsv['H'], $hsv['S'], 0);

        return $r;
    }

    private function TransmitHSV(int $level, int $hue, int $saturation, int $ramp_time): bool
    {
        if ($this->CheckStatus() == self::$STATUS_INVALID) {
            $this->SendDebug(__FUNCTION__, $this->GetStatusText() . ' => skip', 0);
            return false;
        }

        if ($level < 0 || $level > 100) {
            $this->SendDebug(__FUNCTION__, 'level ' . $level . ' is not between 0..100 %', 0);
            return false;
        }
        if ($hue < 0 || $hue > 360) {
            $this->SendDebug(__FUNCTION__, 'hue ' . $hue . ' is not between 0..360 °', 0);
            return false;
        }
        if ($saturation < 0 || $saturation > 100) {
            $this->SendDebug(__FUNCTION__, 'saturation ' . $saturation . ' is not between 0..100 %', 0);
            return false;
        }

        $instID = $this->ReadPropertyInteger('chan1_instID');
        $ident = 'COMBINED_PARAMETER';

        $paramV = [
            'L=' . $level,			// Helligkeit
            'H=' . $hue,			// Farbwert
            'SAT=' . $saturation,	// Sättigung
            'OT=0',					// Einschaltzeit
            'RT=' . $ramp_time,		// Rampenzeit beim Einschalten (sec)
            'RTTOV=0',				// Rampenzeit beim Ausschalten
            'RTTOU=0',				// Einheit von RTTOV (0=sec, 1=min, 3=msec)
        ];
        $paramS = implode(',', $paramV);

        $r = @HM_WriteValueString($instID, $ident, $paramS);
        if ($r == false) {
            $msg = 'HM_WriteValueString(' . $instID . ', \'' . $ident . '\', ' . $paramS . ') failed';
            $this->SendDebug(__FUNCTION__, $msg, 0);
            return false;
        } else {
            $msg = 'HM_WriteValueString(' . $instID . ', \'' . $ident . '\', ' . $paramS . ') succeeded';
            $this->SendDebug(__FUNCTION__, $msg, 0);
            return true;
        }
    }

    // Berechnung eines Lichtwecker-Schrittes im HSV-Farbraum und RGBW-Werten
    // progress 0..1
    private function UNUSED_calcLightWakeupStep(float $progress): array
    {
        // Grenzen absichern
        $progress = max(0.0, min(1.0, $progress));

        // HSV-KURVEN DESIGNEN
        // Hue (H): Wandert von 0° (Tiefrot) zu ca. 50° (Warmgelb)
        $h = 0 + ($progress * 50);

        // Value/Brightness (V): Steigt quadratisch für ein sanfteres Aufwachen im dunklen Bereich
        $v = pow($progress, 2) * 100;

        // Saturation (S): Bleibt lange intensiv, fällt erst in der zweiten Hälfte stark ab für echtes Weiß
        if ($progress < 0.5) {
            $s = 100;
        } else {
            // Linearer Abfall von 100 auf 0 in der zweiten Hälfte
            $s = 100 - (($progress - 0.5) * 2 * 100);
        }

        return [
            'H' => round($h, 1),
            'S' => round($s, 1),
            'V' => round($v, 1),
        ];
    }

    private function calculateSunrise(float $progress, float $minBrightness, float $maxBrightness): array
    {
        // 1. Eingrenzung des Fortschritts zur Sicherheit
        $progress = max(0.0, min(1.0, $progress));

        $maxBrightness = max(0.0, min(1.0, $maxBrightness / 100));
        $minBrightness = max(0.01, min($maxBrightness, $minBrightness / 100));
        // Falls das gewünschte Maximum unter dem Minimum liegt, passen wir das Minimum an
        if ($minBrightness >= $maxBrightness) {
            $minBrightness = $maxBrightness * 0.2;
        }

        $variant = $this->ReadPropertyInteger('wakeup_light_variant');
        if ($variant == 1) {
            // 2. Nicht-lineare Kurve für die Helligkeit (Value) verwenden (Quadratischer Anstieg)
            // Das sorgt dafür, dass es am Anfang sehr sanft hell wird.
            // maxBrightness begrenzt die Helligkeit
            if ($progress == 0.0 || $maxBrightness == 0.0) {
                $v = 0.0;
            } else {
                // Mathematische Mischkurve für den sanften Verlauf (0.0 bis 1.0)
                $kurve = (0.4 * $progress) + (0.6 * pow($progress, 2));

                // Skalierung exakt ZWISCHEN dem Minimum und dem dynamischen Maximum
                $v = $minBrightness + ($kurve * ($maxBrightness - $minBrightness));
            }

            // 3. Berechnung des Farbtons (Hue: 0 - 360)
            // Pfad: Nachtblau (240°) -> Rot (360°/0°) -> Orange (30°) -> Gelb/Warmweiß (55°)
            if ($progress < 0.4) {
                // Erste Phase (Dämmerung): Von Blau (240°) fließend zu reinem Rot (360°)
                $norm = $progress / 0.4;
                $h = 240 + ($norm * 120);
            } else {
                // Zweite Phase (Aufgang): Von Rot (0°) zu Sonnengelb/Warmweiß (55°)
                $norm = ($progress - 0.4) / 0.6;
                $h = 0 + ($norm * 55);
            }

            // 4. Berechnung der Sättigung (Saturation: 0.0 - 1.0)
            // Bleibt am Anfang hoch für kräftige Dämmerungsfarben und fällt am Ende ab
            if ($progress < 0.6) {
                $s = 1.0;
            } else {
                // Entsättigung am Ende für helles, weißeres Licht
                $norm = ($progress - 0.6) / 0.4;
                $s = 1.0 - ($norm * 0.65); // Endet bei ca. 0.35 Sättigung
            }
        }
        if ($variant == 2) {
            // 2. Nicht-lineare Kurve für die Helligkeit (Value) verwenden (Quadratischer Anstieg)
            if ($progress == 0.0 || $maxBrightness == 0.0) {
                $v = 0.0;
            } else {
                $kurve = (0.4 * $progress) + (0.6 * pow($progress, 2));
                $v = $minBrightness + ($kurve * ($maxBrightness - $minBrightness));
            }

            // 3. Berechnung des Farbtons (Hue: 0 - 360) - FIX: Nahtloser Übergang über 360° hinaus
            if ($progress < 0.4) {
                // Erste Phase: Von Blau (240°) zu reinem Rot (360°)
                $norm = $progress / 0.4;
                $h = 240 + ($norm * 120);
            } else {
                // Zweite Phase: Von Rot (360°) weiter zu Sonnengelb (360° + 55° = 415°)
                $norm = ($progress - 0.4) / 0.6;
                $h = 360 + ($norm * 55);
            }
            // Normalisierung auf 0-360 Grad für die HSV-Funktion
            $h = fmod($h, 360.0);

            // 4. Berechnung der Sättigung (Saturation: 0.0 - 1.0)
            if ($progress < 0.6) {
                $s = 1.0;
            } else {
                $norm = ($progress - 0.6) / 0.4;
                $s = 1.0 - ($norm * 0.65); // Endet bei ca. 0.35 Sättigung
            }
        }
        if ($variant == 3) {
            // 2. Nicht-lineare Kurve für die Helligkeit (Value) verwenden (Quadratischer Anstieg)
            if ($progress == 0.0 || $maxBrightness == 0.0) {
                $v = 0.0;
            } else {
                $kurve = (0.4 * $progress) + (0.6 * pow($progress, 2));
                $v = $minBrightness + ($kurve * ($maxBrightness - $minBrightness));
            }

            // 3. Berechnung des Farbtons (Hue: 0 - 360)
            // Pfad: Nachtblau (240°) -> Sattes, warmes Rot (370° / entspricht 10°) -> Sonnengelb (415° / entspricht 55°)
            if ($progress < 0.4) {
                // Erste Phase (Dämmerung): Von Blau (240°) zu einem warmen, satten Rot (370°)
                // Das bricht den Blaustich komplett und führt zu einem sauberen Übergang.
                $norm = $progress / 0.4;
                $h = 240 + ($norm * 130); // 240 + 130 = 370° (entspricht 10° im HSV-Kreis)
            } else {
                // Zweite Phase (Aufgang): Vom warmen Rot (370°) zu Sonnengelb/Warmweiß (415°)
                $norm = ($progress - 0.4) / 0.6;
                $h = 370 + ($norm * 45); // Endet bei 415° (entspricht 55° im HSV-Kreis)
            }
            // Normalisierung auf 0-360 Grad für die HSV-Funktion
            $h = fmod($h, 360.0);

            // 4. Berechnung der Sättigung (Saturation: 0.0 - 1.0)
            if ($progress < 0.6) {
                $s = 1.0;
            } else {
                $norm = ($progress - 0.6) / 0.4;
                $s = 1.0 - ($norm * 0.65); // Endet bei ca. 0.35 Sättigung
            }
        }

        return [
            'H' => (int) round($h),
            'S' => (int) round($s * 100),
            'V' => (int) round($v * 100),
        ];
    }

    public function StartWakeUpLight(): bool
    {
        if ($this->CheckStatus() == self::$STATUS_INVALID) {
            $this->SendDebug(__FUNCTION__, $this->GetStatusText() . ' => skip', 0);
            return false;
        }

        if (IPS_SemaphoreEnter($this->SemaphoreID, $this->SemaphoreTM) == false) {
            $this->SendDebug(__FUNCTION__, 'unable to lock semaphore ' . $this->SemaphoreID, 0);
            return false;
        }

        $paramV = @json_decode((string) $this->ReadAttributeString('wakeup_light_params'), true);
        $step = (int) $this->GetArrayElem($paramV, 'step', 0);
        if ($step > 0) {
            // ein Lauf gilt als hängengeblieben, wenn sein Ende (plus Puffer) längst vorbei ist
            $old_start_ts = (int) $this->GetArrayElem($paramV, 'start_ts', 0);
            $old_duration = (int) $this->GetArrayElem($paramV, 'duration', 0);
            $old_step_delay = (int) $this->GetArrayElem($paramV, 'step_delay', 0);
            if (time() <= $old_start_ts + $old_duration + 2 * $old_step_delay) {
                IPS_SemaphoreLeave($this->SemaphoreID);

                $this->SendDebug(__FUNCTION__, 'already active WakeUp step=' . $step . ', parameters=' . print_r($paramV, true), 0);
                return false;
            }
            $this->SendDebug(__FUNCTION__, 'discard stale WakeUp step=' . $step . ', parameters=' . print_r($paramV, true), 0);
            $this->AddModuleActivity('discarded stale WakeUpLight', self::$ModuleActivityLines);
        }

        $step = 0;
        $start_ts = time();
        $duration = $this->ReadPropertyInteger('wakeup_light_duration') * 60;
        $step_delay = $this->ReadPropertyInteger('wakeup_light_step_delay');
        if ($duration <= 0 || $step_delay <= 0) {
            $this->WriteAttributeString('wakeup_light_params', json_encode([]));
            $this->MaintainTimer('TimerWakeUpLight', 0);

            IPS_SemaphoreLeave($this->SemaphoreID);

            $this->SendDebug(__FUNCTION__, 'invalid duration ' . $duration . 's or step delay ' . $step_delay . 's', 0);
            return false;
        }
        $n_steps = (int) round($duration / $step_delay);
        $min_brightness = $this->ReadPropertyInteger('wakeup_light_min_brightness');
        $max_brightness = $this->ReadPropertyInteger('wakeup_light_max_brightness');
        if ($min_brightness == 0) {
            $min_brightness = 1;
        }
        if ($max_brightness == 0) {
            $max_brightness = 100;
        }
        if ($max_brightness < $min_brightness) {
            $min_brightness = $max_brightness;
        }

        $paramV = [
            'step'              => $step,
            'start_ts'          => $start_ts,
            'duration'          => $duration,
            'step_delay'        => $step_delay,
            'n_steps'           => $n_steps,
            'min_brightness'    => $min_brightness,
            'max_brightness'    => $max_brightness,
        ];

        $this->WriteAttributeString('wakeup_light_params', json_encode($paramV));

        $secs = $step * $step_delay;
        $progress = $secs > 0 ? $secs / $duration : 0;
        $ramp_time = $step_delay - 1;

        $hsv = $this->calculateSunrise($progress, $min_brightness, $max_brightness);
        $r = $this->TransmitHSV($hsv['V'], $hsv['H'], $hsv['S'], $ramp_time);
        if ($r) {
            $st = 'transmission succeeded';
            $paramV['hsv'] = $hsv;
        } else {
            $st = 'transmission failed';
        }
        $_progress = round($progress * 100, 0);
        $this->SendDebug(__FUNCTION__, 'step=' . $step . ', progress=' . $_progress . '%, H=' . $hsv['H'] . ', S=' . $hsv['S'] . ', V=' . $hsv['V'] . ', ' . $st, 0);

        $step++;
        $paramV['step'] = $step;
        $this->WriteAttributeString('wakeup_light_params', json_encode($paramV));

        $delay = $start_ts + ($step * $step_delay) - time();
        if ($delay <= 0) {
            $delay = $step_delay;
        }
        $this->MaintainTimer('TimerWakeUpLight', $delay * 1000);

        IPS_SemaphoreLeave($this->SemaphoreID);

        $msg = 'start WakeUpLight with H=' . $hsv['H'] . ', S=' . $hsv['S'] . ', V=' . $hsv['V'];
        if ($r == false) {
            $msg .= ', transmission failed';
        }
        $this->AddModuleActivity($msg, self::$ModuleActivityLines);

        return true;
    }

    private function LoopWakeUpLight(): bool
    {
        if ($this->CheckStatus() == self::$STATUS_INVALID) {
            $this->SendDebug(__FUNCTION__, $this->GetStatusText() . ' => skip', 0);
            return false;
        }

        if (IPS_SemaphoreEnter($this->SemaphoreID, $this->SemaphoreTM) == false) {
            $this->SendDebug(__FUNCTION__, 'unable to lock semaphore ' . $this->SemaphoreID, 0);
            return false;
        }

        $paramV = @json_decode((string) $this->ReadAttributeString('wakeup_light_params'), true);
        $step = (int) $this->GetArrayElem($paramV, 'step', 0);
        if ($step == 0) {
            $this->WriteAttributeString('wakeup_light_params', json_encode([]));
            $this->MaintainTimer('TimerWakeUpLight', 0);

            IPS_SemaphoreLeave($this->SemaphoreID);

            $this->SendDebug(__FUNCTION__, 'no active WakeUp', 0);
            return false;
        }

        $n_steps = (int) $this->GetArrayElem($paramV, 'n_steps', 0);
        if ($step > $n_steps) {
            $this->WriteAttributeString('wakeup_light_params', json_encode([]));
            $this->MaintainTimer('TimerWakeUpLight', 0);

            IPS_SemaphoreLeave($this->SemaphoreID);

            $this->SendDebug(__FUNCTION__, 'already finished WakeUp', 0);
            return false;
        }

        $start_ts = (int) $this->GetArrayElem($paramV, 'start_ts', 0);
        $step_delay = (int) $this->GetArrayElem($paramV, 'step_delay', 0);
        $duration = (int) $this->GetArrayElem($paramV, 'duration', 0);
        $min_brightness = (int) $this->GetArrayElem($paramV, 'min_brightness', 0);
        $max_brightness = (int) $this->GetArrayElem($paramV, 'max_brightness', 0);
        if ($duration <= 0 || $step_delay <= 0) {
            $this->WriteAttributeString('wakeup_light_params', json_encode([]));
            $this->MaintainTimer('TimerWakeUpLight', 0);

            IPS_SemaphoreLeave($this->SemaphoreID);

            $this->SendDebug(__FUNCTION__, 'invalid parameters ' . print_r($paramV, true), 0);
            return false;
        }

        $secs = $step * $step_delay;
        $progress = $secs > 0 ? $secs / $duration : 0;
        $ramp_time = $step_delay - 1;

        $hsv = $this->calculateSunrise($progress, $min_brightness, $max_brightness);

        $act_hsv = $this->RetrieveActiveHSV();
        if ($act_hsv != $hsv) {
            $r = $this->TransmitHSV($hsv['V'], $hsv['H'], $hsv['S'], $ramp_time);
            if ($r) {
                $st = 'transmission succeeded';
                $paramV['hsv'] = $hsv;
            } else {
                $st = 'transmission failed';
            }
        } else {
            $st = 'unchanged, no transmission';
        }

        $_progress = round($progress * 100, 0);
        $this->SendDebug(__FUNCTION__, 'step=' . $step . ', progress=' . $_progress . '%, H=' . $hsv['H'] . ', S=' . $hsv['S'] . ', V=' . $hsv['V'] . ', ' . $st, 0);

        $step++;
        $paramV['step'] = $step;
        if ($step > $n_steps) {
            $this->SendDebug(__FUNCTION__, 'finished WakeUpLight', 0);
            $this->WriteAttributeString('wakeup_light_params', json_encode([]));
            $this->MaintainTimer('TimerWakeUpLight', 0);
            $_progress = round($progress * 100, 0);
            $msg = 'finished WakeUpLight step=' . ($step - 1) . ', progress=' . $_progress . '% with H=' . $hsv['H'] . ', S=' . $hsv['S'] . ', V=' . $hsv['V'];
        } else {
            $this->SendDebug(__FUNCTION__, 'continue WakeUpLight', 0);
            $this->WriteAttributeString('wakeup_light_params', json_encode($paramV));
            $delay = $start_ts + ($step * $step_delay) - time();
            if ($delay <= 0) {
                $delay = $step_delay;
            }
            $this->MaintainTimer('TimerWakeUpLight', $delay * 1000);
            $_progress = round($progress * 100, 0);
            $msg = 'executed WakeUpLight step=' . ($step - 1) . ', progress=' . $_progress . '% with H=' . $hsv['H'] . ', S=' . $hsv['S'] . ', V=' . $hsv['V'];
        }

        IPS_SemaphoreLeave($this->SemaphoreID);

        $this->AddModuleActivity($msg, self::$ModuleActivityLines);

        return true;
    }

    public function StopWakeUpLight(): bool
    {
        if (IPS_SemaphoreEnter($this->SemaphoreID, $this->SemaphoreTM) == false) {
            $this->SendDebug(__FUNCTION__, 'unable to lock semaphore ' . $this->SemaphoreID, 0);
            return false;
        }

        $paramV = @json_decode((string) $this->ReadAttributeString('wakeup_light_params'), true);
        $step = (int) $this->GetArrayElem($paramV, 'step', 0);
        if ($step == 0) {
            IPS_SemaphoreLeave($this->SemaphoreID);

            $this->SendDebug(__FUNCTION__, 'no active WakeUp', 0);
            return false;
        }

        $this->WriteAttributeString('wakeup_light_params', json_encode([]));
        $this->MaintainTimer('TimerWakeUpLight', 0);

        IPS_SemaphoreLeave($this->SemaphoreID);

        $this->SendDebug(__FUNCTION__, 'stopped WakeUpLight', 0);

        $msg = 'stopped WakeUpLight';
        $this->AddModuleActivity($msg, self::$ModuleActivityLines);

        return true;
    }

    public function FadeOutLight(int $ramp_time): bool
    {
        if ($ramp_time < 0) {
            $this->SendDebug(__FUNCTION__, 'ramp time ' . $ramp_time . ' is < 0', 0);
            return false;
        }

        if ($this->CheckStatus() == self::$STATUS_INVALID) {
            $this->SendDebug(__FUNCTION__, $this->GetStatusText() . ' => skip', 0);
            return false;
        }

        if ($this->InterruptWakeUpLight() == false) {
            return false;
        }

        return $this->TransmitLevel(0, $ramp_time);
    }

    // RGB in RGBW umrechnen
    public function RGB2RGBW(int $r, int $g, int $b): array
    {
        $w = min($r, $g, $b);

        // Weiß-Anteil von den RGB-Kanälen abziehen, um Mischlicht-Verfälschungen zu verhindern
        $r = $r - $w;
        $g = $g - $w;
        $b = $b - $w;

        return [
            'R' => (int) $r,
            'G' => (int) $g,
            'B' => (int) $b,
            'W' => (int) $w,
        ];
    }

    // HSV in RGB umrechnen
    public function HSV2RGB(float $h, float $s, float $v): array
    {
        $s /= 100;
        $v /= 100;

        $c = $v * $s;
        $x = $c * (1 - abs(fmod(($h / 60), 2) - 1));
        $m = $v - $c;

        if ($h >= 0 && $h < 60) {
            [$r, $g, $b] = [$c, $x, 0];
        } elseif ($h >= 60 && $h < 120) {
            [$r, $g, $b] = [$x, $c, 0];
        } elseif ($h >= 120 && $h < 180) {
            [$r, $g, $b] = [0, $c, $x];
        } elseif ($h >= 180 && $h < 240) {
            [$r, $g, $b] = [0, $x, $c];
        } elseif ($h >= 240 && $h < 300) {
            [$r, $g, $b] = [$x, 0, $c];
        } else {
            [$r, $g, $b] = [$c, 0, $x];
        }

        return [
            'R' => (int) round(($r + $m) * 255),
            'G' => (int) round(($g + $m) * 255),
            'B' => (int) round(($b + $m) * 255),
        ];
    }

    // RGB in RGBW umrechnen
    public function HSV2RGBW(float $h, float $s, float $v): array
    {
        $rgb = $this->HSV2RGB($h, $s, $v);
        $rgbw = $this->RGB2RGBW($rgb['R'], $rgb['G'], $rgb['B']);

        return $rgbw;
    }

    public function Kelvin2HSV(int $kelvin, int $brightness): array
    {
        // 1. Eingrenzen und Vorbereiten für die RGB-Näherung
        if ($kelvin < 1000) {
            $kelvin = 1000;
        } elseif ($kelvin > 40000) {
            $kelvin = 40000;
        }
        $temp = $kelvin / 100;

        // --- Schritt A: Kelvin zu RGB Näherung (Tanner Helland Algorithmus) ---
        // Rot
        if ($temp <= 66) {
            $r = 255;
        } else {
            $r = $temp - 60;
            $r = 329.698727446 * pow($r, -0.1332047592);
        }
        // Grün
        if ($temp <= 66) {
            $g = $temp;
            $g = 99.4708025861 * log($g) - 161.1195681661;
        } else {
            $g = $temp - 60;
            $g = 288.1221695283 * pow($g, -0.0755148492);
        }
        // Blau
        if ($temp >= 66) {
            $b = 255;
        } else {
            if ($temp <= 19) {
                $b = 0;
            } else {
                $b = $temp - 10;
                $b = 138.5177312231 * log($b) - 305.0447927307;
            }
        }

        // RGB-Werte auf 0-255 begrenzen und normalisieren (0.0 bis 1.0)
        $r = max(0, min(255, $r)) / 255;
        $g = max(0, min(255, $g)) / 255;
        $b = max(0, min(255, $b)) / 255;

        // --- Schritt B: RGB zu HSV Konvertierung ---
        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $delta = $max - $min;

        // 1. Hue (Farbwert 0 - 360)
        if ($delta == 0) {
            $h = 0; // Weiß/Graustufe, kein messbarer Farbton
        } elseif ($max == $r) {
            $h = 60 * fmod((($g - $b) / $delta), 6);
        } elseif ($max == $g) {
            $h = 60 * ((($b - $r) / $delta) + 2);
        } else {
            $h = 60 * ((($r - $g) / $delta) + 4);
        }
        if ($h < 0) {
            $h += 360;
        }

        // 2. Saturation (Sättigung 0.0 - 1.0)
        $s = ($max == 0) ? 0 : ($delta / $max);

        // 3.Value (Helligkeit 0 - 100)
        if ($brightness < 0) {
            $v = 0;
        } elseif ($brightness > 100) {
            $v = 100;
        } else {
            $v = $brightness;
        }

        return [
            'H' => (int) round($h),
            'S' => (int) round($s * 100),
            'V' => (int) $v,
        ];
    }

    public function Kelvin2RGB(int $kelvin): array
    {
        // Eingrenzung auf den sinnvollen Bereich des Algorithmus
        $kelvin = max(1000, min(40000, $kelvin));
        $temp = $kelvin / 100;

        // Rot berechnen
        if ($temp <= 66) {
            $r = 255;
        } else {
            $r = $temp - 60;
            $r = 329.698727446 * pow($r, -0.1332047592);
            $r = max(0, min(255, $r));
        }

        // Grün berechnen
        if ($temp <= 66) {
            $g = $temp;
            $g = 99.4708025861 * log($g) - 161.1195681661;
            $g = max(0, min(255, $g));
        } else {
            $g = $temp - 60;
            $g = 288.1221695283 * pow($g, -0.0755148492);
            $g = max(0, min(255, $g));
        }

        // Blau berechnen
        if ($temp >= 66) {
            $b = 255;
        } else {
            if ($temp <= 19) {
                $b = 0;
            } else {
                $b = $temp - 10;
                $b = 138.5177312231 * log($b) - 305.0447927307;
                $b = max(0, min(255, $b));
            }
        }

        return [
            'R' => (int) round($r),
            'G' => (int) round($g),
            'B' => (int) round($b)
        ];
    }

    // Kelvin in RGBW umrechnen
    public function Kelvin2RGBW(int $kelvin): array
    {
        $rgb = $this->Kelvin2RGB($kelvin);
        $rgbw = $this->RGB2RGBW($rgb['R'], $rgb['G'], $rgb['B']);

        return $rgbw;
    }

    // RGB in HSV umrechnen
    public function RGB2HSV(int $r, int $g, int $b): array
    {
        // 1. Werte auf den Bereich 0-1 normalisieren
        $rNormal = $r / 255;
        $gNormal = $g / 255;
        $bNormal = $b / 255;

        // 2. Maximum, Minimum und die Differenz (Delta) bestimmen
        $cMax = max($rNormal, $gNormal, $bNormal);
        $cMin = min($rNormal, $gNormal, $bNormal);
        $delta = $cMax - $cMin;

        // 3. Farbton (H) berechnen
        $h = 0;
        if ($delta != 0) {
            if ($cMax == $rNormal) {
                $h = 60 * fmod((($gNormal - $bNormal) / $delta), 6);
            } elseif ($cMax == $gNormal) {
                $h = 60 * ((($bNormal - $rNormal) / $delta) + 2);
            } elseif ($cMax == $bNormal) {
                $h = 60 * ((($rNormal - $gNormal) / $delta) + 4);
            }

            // Negative Winkel korrigieren
            if ($h < 0) {
                $h += 360;
            }
        }

        // 4. Sättigung (S) berechnen
        $s = ($cMax == 0) ? 0 : ($delta / $cMax) * 100;

        // 5. Helligkeit / Wert (V) berechnen
        $v = $cMax * 100;

        // Werte runden und als Array zurückgeben
        return [
            'H' => (int) round($h),
            'S' => (int) round($s),
            'V' => (int) round($v),
        ];
    }

    public function RGB2Kelvin(int $r, int $g, int $b): false|int
    {
        // 1. Normalisierung auf den Bereich 0.0 - 1.0
        $r = $r / 255.0;
        $g = $g / 255.0;
        $b = $b / 255.0;

        // Gamma-Korrektur (sRGB in lineares RGB umwandeln)
        $r = ($r > 0.04045) ? pow(($r + 0.055) / 1.055, 2.4) : ($r / 12.92);
        $g = ($g > 0.04045) ? pow(($g + 0.055) / 1.055, 2.4) : ($g / 12.92);
        $b = ($b > 0.04045) ? pow(($b + 0.055) / 1.055, 2.4) : ($b / 12.92);

        // 2. Umrechnung in den CIE XYZ Farbraum
        $x = $r * 0.4124 + $g * 0.3576 + $b * 0.1805;
        $y = $r * 0.2126 + $g * 0.7152 + $b * 0.0722;
        $z = $r * 0.0193 + $g * 0.1192 + $b * 0.9505;

        // Schutz vor Division durch Null
        if (($x + $y + $z) == 0) {
            return false;
        }

        // 3. Berechnung der CIE xy-Koordinaten
        $cieX = $x / ($x + $y + $z);
        $cieY = $y / ($x + $y + $z);

        // 4. McCamy-Formel zur Schätzung von Kelvin
        // Epizentrum für die Kurve (nach McCamy)
        $xe = 0.3320;
        $ye = 0.1858;

        $n = ($cieX - $xe) / ($ye - $cieY);

        // Polynom-Berechnung
        $kelvin = 449.0 * pow($n, 3) + 3525.0 * pow($n, 2) + 6823.3 * $n + 5520.33;

        // Kelvin-Werte machen physikalisch meist nur zwischen 1.000K und 15.000K Sinn
        if ($kelvin < 0 || $kelvin > 15000) {
            return false;
        }

        return (int) round($kelvin);
    }

    public function HSV2Kelvin(float $h, float $s, float $v): int
    {
        $rgb = $this->HSV2RGB($h, $s, $v);
        $kelvin = $this->RGB2Kelvin($rgb['R'], $rgb['G'], $rgb['B']);

        return (int) $kelvin;
    }

    public function Val2RGB(int $val): array
    {
        return [
            'R' => ($val >> 16) & 0xFF,
            'G' => ($val >> 8) & 0xFF,
            'B' => $val & 0xFF,
        ];
    }

    public function RGB2Val(int $r, int $g, int $b): int
    {
        return ($r << 16) | ($g << 8) | $b;
    }
}
