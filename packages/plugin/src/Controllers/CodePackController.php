<?php

namespace Solspace\Calendar\Controllers;

use craft\helpers\UrlHelper;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Library\CodePack\CodePack;
use Solspace\Calendar\Library\CodePack\Exceptions\FileObject\FileObjectException;
use Solspace\Calendar\Library\Helpers\PermissionHelper;
use Solspace\Calendar\Resources\Bundles\CodePackBundle;
use Symfony\Component\Filesystem\Exception\IOExceptionInterface;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\Response;

class CodePackController extends BaseController
{
    public const FLASH_VAR_KEY = 'codepack_prefix';

    private const DEFAULT_PREFIX = 'calendar-demo';
    private const INVALID_PREFIX = 'Enter a folder name using letters, numbers, hyphens, underscores, or dots. Start with a letter or number.';

    /**
     * @throws ForbiddenHttpException
     */
    public function init(): void
    {
        PermissionHelper::requirePermission(Calendar::PERMISSION_SETTINGS);

        parent::init();
    }

    /**
     * Show CodePack contents
     * Provide the means to prefix the CodePack.
     */
    public function actionListContents(): Response
    {
        $this->view->registerAssetBundle(CodePackBundle::class);

        $codePack = $this->getCodePack();

        $postInstallPrefix = \Craft::$app->session->getFlash(self::FLASH_VAR_KEY);
        if ($postInstallPrefix) {
            return $this->renderTemplate(
                'calendar/code-pack/_post_install',
                [
                    'crumbs' => $this->getCrumbs(),
                    'codePack' => $codePack,
                    'prefix' => CodePack::getCleanPrefix($postInstallPrefix),
                ]
            );
        }

        return $this->renderInstaller($codePack, self::DEFAULT_PREFIX);
    }

    public function actionInstall(): Response
    {
        $this->requirePostRequest();
        if (!\Craft::$app->getConfig()->getGeneral()->allowAdminChanges) {
            throw new ForbiddenHttpException();
        }

        $prefix = $this->getPostedPrefix();
        $codePack = $this->getCodePack();

        try {
            $codePack->install($prefix);
        } catch (FileObjectException|IOExceptionInterface $exception) {
            $message = strip_tags(str_replace('<br>', ' ', $exception->getMessage()));
            if ($this->request->getAcceptsJson()) {
                return $this->asJson(['success' => false, 'message' => $message]);
            }

            return $this->renderInstaller($codePack, $prefix, $message);
        }

        if ($this->request->getAcceptsJson()) {
            return $this->asJson([
                'success' => true,
                'html' => $this->view->renderTemplate('calendar/code-pack/_success', [
                    'codePack' => $codePack,
                    'prefix' => $prefix,
                ]),
            ]);
        }

        \Craft::$app->session->setFlash(self::FLASH_VAR_KEY, $prefix);

        return $this->redirectToPostedUrl();
    }

    public function actionCheckDestination(): Response
    {
        $this->requirePostRequest();

        return $this->asJson([
            'templatesExist' => $this->destinationExists($this->getCodePack(), $this->getPostedPrefix()),
        ]);
    }

    private function renderInstaller(CodePack $codePack, string $prefix, ?string $error = null): Response
    {
        $context = [
            'crumbs' => $this->getCrumbs(),
            'codePack' => $codePack,
            'prefix' => $prefix,
            'readOnly' => !\Craft::$app->getConfig()->getGeneral()->allowAdminChanges,
            'templatesExist' => $this->destinationExists($codePack, $prefix),
        ];
        if (null !== $error) {
            $context['exceptionMessage'] = $error;
        }

        return $this->renderTemplate('calendar/code-pack', $context);
    }

    private function getPostedPrefix(): string
    {
        $prefix = $this->request->getBodyParam('prefix');
        if (!\is_string($prefix) || !preg_match('/^[\pL\pN][\pL\pN._-]*$/uD', $prefix)) {
            throw new BadRequestHttpException(Calendar::t(self::INVALID_PREFIX));
        }

        return $prefix;
    }

    private function destinationExists(CodePack $codePack, string $prefix): bool
    {
        foreach ([$codePack->getTemplates(), $codePack->getAssets()] as $component) {
            $path = $component->getInstallDirectoryPath().'/'.$prefix;
            clearstatcache(true, $path);
            if (file_exists($path) || is_link($path)) {
                return true;
            }
        }

        return false;
    }

    private function getCrumbs(): array
    {
        return [
            [
                'label' => Calendar::t(Calendar::getInstance()->name),
                'url' => UrlHelper::cpUrl('calendar'),
            ],
            [
                'label' => Calendar::t('Settings'),
                'url' => UrlHelper::cpUrl('calendar/settings'),
            ],
            [
                'label' => Calendar::t('Demo Templates'),
                'url' => UrlHelper::cpUrl('calendar/settings/demo-templates'),
                'current' => true,
            ],
        ];
    }

    private function getCodePack(): CodePack
    {
        return new CodePack(__DIR__.'/../codepack');
    }
}
