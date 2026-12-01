<?php

namespace Solspace\Calendar\Models;

use craft\base\Field;
use craft\base\Model;
use craft\behaviors\FieldLayoutBehavior;
use craft\fields\PlainText;
use craft\helpers\ArrayHelper;
use craft\helpers\Cp;
use craft\helpers\UrlHelper;
use craft\models\FieldLayout;
use craft\models\Site;
use craft\validators\HandleValidator;
use craft\validators\UniqueValidator;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Event;
use Solspace\Calendar\Library\Helpers\ColorHelper;
use Solspace\Calendar\Library\Helpers\DateHelper;
use Solspace\Calendar\Records\CalendarRecord;

class CalendarModel extends Model implements \JsonSerializable
{
    public const COLOR_LIGHTEN_MULTIPLIER = 0.2;
    public const COLOR_DARKEN_MULTIPLIER = -0.2;
    public const TYPE_EVENTS = 'events';
    public const TYPE_BOOKING = 'booking';

    public string $type = self::TYPE_EVENTS;
    public array $scheduling = [];

    public ?int $id = null;

    public ?string $uid = null;

    public ?string $name = null;

    public ?string $handle = null;

    public ?string $description = null;

    public ?string $color = null;

    public ?int $fieldLayoutId = null;

    public ?string $titleFormat = null;

    public ?string $titleLabel = null;

    public ?bool $hasTitleField = null;

    public ?string $titleTranslationMethod = null;

    public ?string $titleTranslationKeyFormat = null;

    public ?string $descriptionFieldHandle = null;

    public ?string $locationFieldHandle = null;

    public ?string $icsHash = null;

    public ?string $icsTimezone = null;

    public ?bool $allowRepeatingEvents = null;

    /** @var CalendarSiteSettingsModel[] */
    private ?array $siteSettings = null;

    private ?FieldLayout $fieldLayout = null;

    /**
     * Returns the calendar $name property.
     */
    public function __toString(): string
    {
        return $this->name;
    }

    public function getIsScheduling(): bool
    {
        return self::TYPE_BOOKING === $this->type;
    }

    public function getSchedulingSettings(): SchedulingSettings
    {
        return new SchedulingSettings($this->scheduling);
    }

    public static function typeOptions(): array
    {
        return [self::TYPE_EVENTS => Calendar::t('Events'), self::TYPE_BOOKING => Calendar::t('Bookings')];
    }

    public function validateScheduling(): void
    {
        if ($this->getIsScheduling()) {
            $settings = $this->getSchedulingSettings();
            if (!$settings->validate()) {
                foreach ($settings->getErrorSummary(true) as $message) {
                    $this->addError('scheduling', $message);
                }
            }
        }
    }

    public static function create(?SchedulingSettings $bookingDefaults = null): self
    {
        $model = new self();
        if ($bookingDefaults) {
            $model->scheduling = $bookingDefaults->toArray();
        }
        $model->color = ColorHelper::randomColor();
        $model->titleLabel = 'Title';
        $model->hasTitleField = true;
        $model->icsTimezone = DateHelper::FLOATING_TIMEZONE;
        $model->allowRepeatingEvents = true;
        $model->titleTranslationMethod = Field::TRANSLATION_METHOD_SITE;
        $model->titleTranslationKeyFormat = null;

        return $model;
    }

    public function behaviors(): array
    {
        $behaviors = parent::behaviors();
        $behaviors['fieldLayout'] = [
            'class' => FieldLayoutBehavior::class,
            'elementType' => Event::class,
        ];

        return $behaviors;
    }

    /**
     * Regenerates the ICS Hash, sets it and returns it.
     */
    public function regenerateIcsHash(): string
    {
        $hash = bin2hex(random_bytes(32));

        $this->icsHash = $hash;

        return $hash;
    }

    /**
     * @return string - hex
     */
    public function getLighterColor(): string
    {
        return ColorHelper::lightenDarkenColour($this->color, self::COLOR_LIGHTEN_MULTIPLIER);
    }

    public function getDarkerColor(): string
    {
        return ColorHelper::lightenDarkenColour($this->color, self::COLOR_DARKEN_MULTIPLIER);
    }

    /**
     * @return string - "black" or "white"
     */
    public function getContrastColor(): string
    {
        return ColorHelper::getContrastYIQ($this->color);
    }

    public function getIcsUrl(): ?string
    {
        if (!$this->icsHash || $this->getIsScheduling()) {
            return null;
        }

        $request = \Craft::$app->getRequest();
        $sites = \Craft::$app->getSites();
        $isCp = $request->getIsCpRequest();
        $site = ($isCp && \Craft::$app->getIsMultiSite() ? Cp::requestedSite() : null) ?? $sites->getCurrentSite();
        if ($isCp && \Craft::$app->getIsMultiSite()) {
            $editableSiteIds = $sites->getEditableSiteIds();
            if (!\in_array($site->id, $editableSiteIds, true) || !$this->getSiteSettingsForSite($site->id)) {
                foreach ($sites->getAllSites(false) as $candidate) {
                    if (\in_array($candidate->id, $editableSiteIds, true) && $this->getSiteSettingsForSite($candidate->id)) {
                        $site = $candidate;

                        break;
                    }
                }
                if (!\in_array($site->id, $editableSiteIds, true)) {
                    return null;
                }
            }
        }

        $token = $this->getIcsToken($site);
        if (null === $token) {
            return null;
        }

        $params = ['hash' => $token.'.ics'];
        if (\Craft::$app->getIsMultiSite()) {
            $params['site'] = $site->handle;
        }

        $action = 'calendar/api/ics';
        $config = \Craft::$app->getConfig()->getGeneral();
        $url = UrlHelper::actionUrl($action, $params);
        $baseUrl = UrlHelper::stripQueryString($url);
        $path = $config->actionTrigger.'/'.$action;
        if ($config->pathParam && !$config->usePathInfo) {
            $params = [$config->pathParam => $path] + $params;
        } elseif ($config->cpTrigger && ($config->headlessMode || $request->getIsCpRequest())) {
            $cpPath = '/'.$config->cpTrigger.'/'.$path;
            if (str_ends_with($baseUrl, $cpPath)) {
                $baseUrl = substr($baseUrl, 0, -\strlen($cpPath)).'/'.$path;
            }
        }

        return UrlHelper::urlWithParams($baseUrl, $params);
    }

    public function getIcsToken(Site $site): ?string
    {
        if (!$this->uid || !$this->icsHash || $this->getIsScheduling() || !$this->getSiteSettingsForSite($site->id)) {
            return null;
        }

        $key = \Craft::$app->getConfig()->getGeneral()->securityKey;
        if ('' === $key) {
            return null;
        }

        $signature = hash_hmac('sha256', "calendar-ics\0{$this->uid}\0{$site->uid}\0{$this->icsHash}", $key);

        return $this->uid.'.'.$signature;
    }

    public function getIcsTimezone(): string
    {
        return $this->icsTimezone ?: DateHelper::FLOATING_TIMEZONE;
    }

    public function getDescriptionFieldHandles(): array
    {
        $fieldList = [];
        if ($this->getFieldLayout()) {
            foreach ($this->getFieldLayout()->getCustomFields() as $field) {
                $fieldList[$field->handle] = $field->name;
            }
        }

        return $fieldList;
    }

    public function getLocationFieldHandles(): array
    {
        return $this->getDescriptionFieldHandles();
    }

    /**
     * Shared ICS mappings that can be edited as text in the quick-create popup.
     * Other field types remain available for ICS exports.
     *
     * @return array<string, string>
     */
    public function getQuickCreateFieldHandles(): array
    {
        $handles = [];
        $layout = $this->getFieldLayout();
        foreach (['location' => $this->locationFieldHandle, 'description' => $this->descriptionFieldHandle] as $key => $handle) {
            if ($handle && $layout?->getFieldByHandle($handle) instanceof PlainText) {
                $handles[$key] = $handle;
            }
        }

        return $handles;
    }

    /**
     * Required flags belong to field layout elements, not the shared Craft field.
     *
     * @return array<string, bool>
     */
    public function getQuickCreateRequiredFields(): array
    {
        $handles = $this->getQuickCreateFieldHandles();
        $required = array_fill_keys(array_keys($handles), false);
        foreach ($this->getFieldLayout()?->getCustomFieldElements() ?? [] as $element) {
            foreach ($handles as $key => $handle) {
                if ($element->getField()->handle === $handle) {
                    $required[$key] = (bool) $element->required;
                }
            }
        }

        return $required;
    }

    /**
     * Returns the owner's field layout.
     */
    public function getFieldLayout(): ?FieldLayout
    {
        if (null === $this->fieldLayout && $this->fieldLayoutId) {
            $this->fieldLayout = \Craft::$app->getFields()->getLayoutById($this->fieldLayoutId);

            if (null === $this->fieldLayout) {
                $this->fieldLayout = new FieldLayout();
                $this->fieldLayout->type = Event::class;
            }
        }

        return $this->fieldLayout;
    }

    /**
     * Sets the owner's field layout.
     */
    public function setFieldLayout(FieldLayout $fieldLayout): void
    {
        $this->fieldLayout = $fieldLayout;
    }

    /**
     * Returns the section's site-specific settings, indexed by site ID.
     *
     * @return CalendarSiteSettingsModel[]
     */
    public function getSiteSettings(): array
    {
        if (null !== $this->siteSettings) {
            return $this->siteSettings;
        }

        if (!$this->id) {
            return [];
        }

        $this->setSiteSettings(Calendar::getInstance()->calendarSites->getSiteSettingsForCalendar($this));

        return $this->siteSettings;
    }

    /**
     * Sets the section's site-specific settings.
     *
     * @param CalendarSiteSettingsModel[] $siteSettings
     */
    public function setSiteSettings(array $siteSettings): void
    {
        $this->siteSettings = ArrayHelper::index($siteSettings, 'siteId');

        foreach ($this->siteSettings as $settings) {
            $settings->setCalendar($this);
        }
    }

    public function getSiteSettingsForSite(int $siteId): ?CalendarSiteSettingsModel
    {
        $settings = $this->getSiteSettings();

        if (isset($settings[$siteId])) {
            return $settings[$siteId];
        }

        return null;
    }

    public function getUriFormat(int $siteId): ?string
    {
        $settings = $this->getSiteSettingsForSite($siteId);

        if (!$settings) {
            return null;
        }

        return $settings->hasUrls && $settings->uriFormat ? $settings->uriFormat : null;
    }

    public function jsonSerialize(): array
    {
        return $this->getConfig();
    }

    public function attributeLabels(): array
    {
        return array_merge(parent::attributeLabels(), [
            'name' => Calendar::t('Name'),
            'handle' => Calendar::t('Handle'),
            'titleFormat' => \Craft::t('app', 'Title Format'),
            'titleLabel' => \Craft::t('app', 'Title Field Label'),
        ]);
    }

    public function rules(): array
    {
        return $this->defineRules();
    }

    public function defineRules(): array
    {
        $rules = parent::defineRules();
        $rules[] = [['type'], 'in', 'range' => array_keys(self::typeOptions())];
        $rules[] = [['scheduling'], 'validateScheduling'];

        $rules[] = [
            ['name', 'handle'],
            'required',
        ];

        $rules[] = [
            ['name', 'handle'],
            'string',
            'max' => 255,
        ];

        $rules[] = [
            ['handle'],
            HandleValidator::class,
            'reservedWords' => ['title'],
        ];

        $rules[] = [
            ['name'],
            UniqueValidator::class,
            'targetClass' => CalendarRecord::class,
            'targetAttribute' => ['name'],
            'comboNotUnique' => \Craft::t('yii', '{attribute} "{value}" has already been taken.'),
        ];

        $rules[] = [
            ['handle'],
            UniqueValidator::class,
            'targetClass' => CalendarRecord::class,
            'targetAttribute' => ['handle'],
            'comboNotUnique' => \Craft::t('yii', '{attribute} "{value}" has already been taken.'),
        ];

        $rules[] = [
            ['titleFormat'],
            'required',
            'when' => static function (self $model) {
                return !$model->hasTitleField;
            },
        ];

        $rules[] = [
            ['titleLabel'],
            'required',
            'when' => static function (self $model) {
                return $model->hasTitleField;
            },
        ];

        return $rules;
    }

    public function getConfig(): array
    {
        $config = [
            'type' => $this->type,
            'scheduling' => $this->scheduling,
            'id' => $this->id,
            'uid' => $this->uid,
            'name' => $this->name,
            'handle' => $this->handle,
            'description' => $this->description,
            'color' => $this->color,
            'fieldLayoutId' => $this->fieldLayoutId,
            'titleFormat' => $this->titleFormat,
            'titleLabel' => $this->titleLabel,
            'hasTitleField' => $this->hasTitleField,
            'titleTranslationMethod' => $this->titleTranslationMethod,
            'titleTranslationKeyFormat' => $this->titleTranslationKeyFormat,
            'descriptionFieldHandle' => $this->descriptionFieldHandle,
            'locationFieldHandle' => $this->locationFieldHandle,
            'icsHash' => $this->icsHash,
            'icsTimezone' => $this->icsTimezone,
            'allowRepeatingEvents' => $this->allowRepeatingEvents,
        ];

        foreach ($this->getSiteSettings() as $siteId => $siteSettings) {
            $config['siteSettings'][$siteSettings['uid']] = [
                'id' => (int) $siteSettings['id'],
                'uid' => $siteSettings['uid'],
                'calendarId' => (int) $siteSettings['calendarId'],
                'siteId' => (int) $siteSettings['siteId'],
                'enabledByDefault' => (bool) $siteSettings['enabledByDefault'],
                'hasUrls' => (bool) $siteSettings['hasUrls'],
                'uriFormat' => $siteSettings['uriFormat'] ?: null,
                'template' => $siteSettings['template'] ?: null,
            ];
        }

        return $config;
    }
}
