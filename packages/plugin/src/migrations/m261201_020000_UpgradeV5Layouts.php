<?php

namespace Solspace\Calendar\migrations;

use craft\db\Migration;
use craft\db\Query;
use craft\fieldlayoutelements\TitleField;
use craft\helpers\StringHelper;
use craft\models\FieldLayout;
use craft\models\FieldLayoutTab;
use Solspace\Calendar\Bundles\FieldLayouts\Elements\EventFieldElement\EventFieldElement;
use Solspace\Calendar\Bundles\ProjectConfig\ProjectConfigBundle;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Event;
use Solspace\Calendar\Records\CalendarRecord;

class m261201_020000_UpgradeV5Layouts extends Migration
{
    public function safeUp(): bool
    {
        $calendars = (new Query())
            ->select(['id', 'uid', 'fieldLayoutId', 'hasTitleField', 'titleLabel'])
            ->from(CalendarRecord::TABLE)
            ->orderBy(['id' => \SORT_ASC])
            ->all($this->db)
        ;
        $fields = \Craft::$app->getFields();
        $projectConfig = \Craft::$app->getProjectConfig();

        foreach ($calendars as $calendar) {
            $layout = $calendar['fieldLayoutId'] ? $fields->getLayoutById((int) $calendar['fieldLayoutId']) : null;
            $layout ??= new FieldLayout(['type' => Event::class, 'uid' => StringHelper::UUID()]);
            $this->ensureEventField($layout, (bool) $calendar['hasTitleField'], $calendar['titleLabel']);
            if (!$fields->saveLayout($layout)) {
                throw new \RuntimeException('Could not save the event field layout for Calendar '.$calendar['id'].'.');
            }
            $this->db->createCommand()->update(CalendarRecord::TABLE, ['fieldLayoutId' => $layout->id], ['id' => $calendar['id']])->execute();

            $path = Calendar::CONFIG_CALENDAR_PATH.'.'.$calendar['uid'];
            $config = $projectConfig->get($path);
            if (null !== $config) {
                // Calendar 5 added new site rows without updating the calendar's project config.
                // Include them before the config change reconciles the layout and site assignments.
                $config['siteSettings'] = ProjectConfigBundle::buildCalendarSitesConfig((int) $calendar['id']);
                $config['fieldLayout'] = ['uid' => $layout->uid] + $layout->getConfig();
                $projectConfig->set($path, $config);
            }
        }

        return true;
    }

    public function safeDown(): bool
    {
        return false;
    }

    private function ensureEventField(FieldLayout $layout, bool $hasTitleField, ?string $titleLabel): void
    {
        $tabs = $layout->getTabs();
        if (!$tabs) {
            $tab = new FieldLayoutTab(['name' => 'Content', 'uid' => StringHelper::UUID()]);
            $tab->setLayout($layout);
            $tabs = [$tab];
        }
        $tabIndex = 0;
        $elementIndex = 0;
        $eventField = null;
        foreach ($tabs as $index => $tab) {
            $elements = [];
            foreach ($tab->getElements() as $element) {
                if ($element instanceof EventFieldElement) {
                    $eventField ??= $element;

                    continue;
                }
                $elements[] = $element;
                if ($hasTitleField && $element instanceof TitleField) {
                    $tabIndex = $index;
                    $elementIndex = \count($elements);
                }
            }
            $tab->setElements($elements);
        }

        $tab = $tabs[$tabIndex];
        $elements = $tab->getElements();
        if ($hasTitleField && 0 === $elementIndex) {
            $titleField = new TitleField(['uid' => StringHelper::UUID(), 'label' => $titleLabel ?: 'Title']);
            array_unshift($elements, $titleField);
            $elementIndex = 1;
        }
        $eventField ??= new EventFieldElement();
        $eventField->uid ??= StringHelper::UUID();
        array_splice($elements, $elementIndex, 0, [$eventField]);
        $tab->setElements($elements);
        $layout->setTabs($tabs);
    }
}
