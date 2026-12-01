<?php

namespace Solspace\Calendar\Library\Export;

use Solspace\Calendar\Elements\Db\EventQuery;

abstract class AbstractExportCalendar implements ExportCalendarInterface
{
    public const MIME_TYPE = 'text/calendar; charset=utf-8';

    private ?EventQuery $eventQuery = null;

    private ?array $options = null;

    final public function __construct(EventQuery $events, array $options = [])
    {
        $this->eventQuery = $events;
        $this->options = $options;
    }

    /**
     * Collects the exportable string and outputs it
     * Sets headers to file download and content-type to text/calendar.
     */
    final public function export(bool $asFileUpload = true, bool $shouldExit = true): void
    {
        $exportString = $this->prepareStringForExport();

        $response = \Craft::$app->getResponse();
        $response->setNoCacheHeaders();
        $filename = time().'.ics';

        if ($shouldExit) {
            \Craft::$app->end(0, $response->sendContentAsFile($exportString, $filename, [
                'mimeType' => self::MIME_TYPE,
                'inline' => !$asFileUpload,
            ]));
        }

        $headers = $response->getHeaders();
        $headers->set('Content-Type', self::MIME_TYPE);
        if ($asFileUpload) {
            $headers->set('Content-Disposition', 'attachment; filename="'.$filename.'"');
        }

        echo $exportString;
    }

    /**
     * Collects the exportable string and returns it.
     */
    final public function output(): string
    {
        return $this->prepareStringForExport();
    }

    /**
     * Collect events and parse them, and build a string
     * That will be exported to a file.
     */
    abstract protected function prepareStringForExport(): string;

    final protected function getEventQuery(): EventQuery
    {
        return $this->eventQuery;
    }

    final protected function getOption(string $key, mixed $defaultValue = null): mixed
    {
        return $this->options[$key] ?? $defaultValue;
    }

    final protected function prepareString(string $string): string
    {
        $string = (string) preg_replace('/\R/u', "\n", $string);
        $string = (string) str_replace(
            ['\\', ',', ';', "\n"],
            ['\\\\', '\,', '\;', '\n'],
            $string,
        );

        return trim($string);
    }

    final protected function foldLine(string $line): string
    {
        $characters = preg_split('//u', $line, -1, \PREG_SPLIT_NO_EMPTY);
        if (!$characters) {
            return $line;
        }

        $lines = [];
        $current = '';
        $limit = 75;

        foreach ($characters as $character) {
            if (\strlen($current.$character) > $limit) {
                $lines[] = $current;
                $current = $character;
                $limit = 74;

                continue;
            }

            $current .= $character;
        }

        if ('' !== $current) {
            $lines[] = $current;
        }

        return implode("\r\n ", $lines);
    }
}
