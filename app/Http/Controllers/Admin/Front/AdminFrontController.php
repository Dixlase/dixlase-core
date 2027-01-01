<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 *
 * Dixlase is dual-licensed. You may use this file under either:
 *
 *   (a) the GNU Affero General Public License version 3, as
 *       published by the Free Software Foundation, together with the
 *       Dixlase Plugin and Theme Exception (see
 *       LICENSE-EXCEPTIONS for full exception terms); or
 *
 *   (b) a commercial license agreement obtained from exc-D inc.
 *       (see LICENSE-COMMERCIAL, or contact info@dixlase.org).
 *
 * Unless you have entered into a commercial license agreement, this
 * file is governed by the AGPL terms below.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, version 3 of the License.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

namespace App\Http\Controllers\Admin\Front;

use App\Actions\Content\DiscardFileContentAction;
use App\Actions\Content\PublishFileContentAction;
use App\Actions\FrontPage\CreateFrontPageAction;
use App\Actions\FrontPage\DeleteFrontPageAction;
use App\Actions\FrontPage\UpdateFrontPageAction;
use App\Actions\Settings\UpdateSettingsAction;
use App\Actors\MemberActor;
use App\Contracts\Repositories\FrontSettingRepositoryInterface;
use App\Contracts\Repositories\SiteSettingRepositoryInterface;
use App\Enums\ContentEditorType;
use App\Enums\ContentPublishMode;
use App\Enums\ContentStorageType;
use App\Enums\Permission;
use App\Helpers\AdminHelper;
use App\Helpers\CaptchaHelper;
use App\Http\Controllers\Admin\AdminLoggedInController;
use App\Http\Controllers\Admin\Front\Concerns\SharesFrontPageEditability;
use App\Http\Requests\Admin\Front\AdminFrontCreateRequest;
use App\Http\Requests\Admin\Front\AdminFrontEditUpdateRequest;
use App\Http\Requests\Admin\Front\AdminFrontSettingsUpdateRequest;
use App\Models\FrontPage;
use App\Presenters\Admin\ContentEditorPresenter;
use App\Presenters\Admin\RevisionDiffPresenter;
use App\Services\Content\FileContentPublisher;
use App\Services\Content\ScriptAuthoringPolicy;
use App\Services\ContentPreviewService;
use App\Services\Editor\EditorManager;
use App\Services\Front\FrontPageDisplayResolver;
use App\Services\FrontPageContentService;
use App\Services\FrontPageRevisionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminFrontController extends AdminLoggedInController
{
    use SharesFrontPageEditability;

    /**
     * Constructor
     */
    public function __construct(
        protected FrontSettingRepositoryInterface $frontSettingRepository,
        protected SiteSettingRepositoryInterface $siteSettingRepository,
        protected FrontPageContentService $contentService,
        protected ContentPreviewService $previewService,
    ) {
        parent::__construct();
    }

    /**
     * Front page master (list)
     */
    public function index(): View
    {
        $this->setDescription(__('admin/front.index.description'));
        $this->shareFrontPageEditability();

        $frontPage = FrontPage::findByType('main_content');
        $languages = config('language.languages', []);

        // Editor type labels
        $editorTypeLabel = null;
        $storageTypeLabel = null;
        $langName = null;

        if ($frontPage) {
            $editorTypeLabel = __($frontPage->editor_type->translationKey());
            $storageTypeLabel = __($frontPage->storage_type->translationKey());
            $langName = $languages[$frontPage->lang] ?? $frontPage->lang;
        }

        $this->viewParams['frontPage'] = $frontPage;
        $this->viewParams['editorTypeLabel'] = $editorTypeLabel;
        $this->viewParams['storageTypeLabel'] = $storageTypeLabel;
        $this->viewParams['langName'] = $langName;

        // Render front page content for preview
        $previewContent = null;
        if ($frontPage && $frontPage->isPublished()) {
            $rawContent = $this->contentService->getContent($frontPage, $frontPage->lang);
            if ($rawContent) {
                $previewContent = $this->previewService->render($rawContent, $frontPage->editor_type);
            }
        }
        $this->viewParams['previewContent'] = $previewContent;
        $this->viewParams['previewFrameUrl'] = route('admin.front.preview-frame');
        $this->viewParams['newTabPreviewUrl'] = route('admin.front.preview-page');

        return view('admin::front/index', $this->viewParams);
    }

    /**
     * Front page creation form
     */
    public function create(): View|RedirectResponse
    {
        // Redirect to edit if content exists
        $existing = FrontPage::findByType('main_content');
        if ($existing) {
            return redirect()->route('admin.front.edit');
        }

        $this->setDescription(__('admin/front.create.description'));
        $this->shareFrontPageEditability();

        $languages = collect(config('language.languages', []))->mapWithKeys(
            fn ($label, $code) => [$code => __("common.{$code}")]
        )->all();
        $templates = $this->buildTemplateData();

        // Use user's profile language as default value
        $userLocale = auth()->user()?->locale?->value ?? array_key_first($languages);

        $editorManager = app(EditorManager::class);
        $enabledByPlugin = $editorManager->getAvailableEditorTypes();
        $guiEditorInfo = ContentEditorPresenter::guiEditorInfo();

        $this->viewParams['languages'] = $languages;
        // Offer only what this member may actually save: the create and
        // update actions refuse an HTML body from anyone below ADMIN, and a
        // control that is certain to be refused should not be on the form.
        $member = Auth::guard('member')->user();
        $mayAuthorScripts = ScriptAuthoringPolicy::canAuthorScripts($member);
        $creatableSlugs = ScriptAuthoringPolicy::creatableEditorSlugs($member);

        $this->viewParams['mayAuthorScripts'] = $mayAuthorScripts;
        $this->viewParams['editorCardOptions'] = array_values(array_filter(
            ContentEditorType::radioCardOptions(ContentStorageType::DATABASE, [], $enabledByPlugin),
            static fn (array $option): bool => in_array($option['value'] ?? '', $creatableSlugs, true),
        ));
        $this->viewParams['editorOptions'] = ContentEditorType::optionsFor(ContentStorageType::DATABASE);
        $this->viewParams['storageOptions'] = ContentStorageType::optionsWithDescription();
        $this->viewParams['templates'] = $templates;
        $this->viewParams['defaultLang'] = $userLocale;
        $this->viewParams['defaultStorageType'] = ContentStorageType::DATABASE->slug();
        $this->viewParams['fileStorageBasePath'] = 'storage/app/private/'.$this->contentService->getBasePath();
        $this->viewParams['guiEditorInfo'] = $guiEditorInfo;
        $this->viewParams['guiEditorAssetHtml'] = $guiEditorInfo ? ContentEditorPresenter::editorAssetHtml($guiEditorInfo) : '';
        $this->viewParams['previewFrameUrl'] = route('admin.front.preview-frame');
        $this->viewParams['previewUrl'] = route('admin.front.preview');
        $this->viewParams['newTabPreviewUrl'] = route('admin.front.preview-page');

        return view('admin::front/create', $this->viewParams);
    }

    /**
     * Save front page creation
     */
    public function store(AdminFrontCreateRequest $request): RedirectResponse
    {
        $actor = new MemberActor(AdminHelper::getMember());
        $result = app(CreateFrontPageAction::class)->execute($actor, $request->validated());

        // The action can refuse (an HTML body from a member who may not
        // author scripts); say so instead of reporting a page that was
        // never created.
        if (! $result->success) {
            return redirect()
                ->route('admin.front.create')
                ->withInput()
                ->with('error', $result->message);
        }

        return redirect()
            ->route('admin.front.edit')
            ->with('success', __('admin/front.create.create_success'));
    }

    /**
     * Front page edit form
     */
    public function edit(): View|RedirectResponse
    {
        $this->setDescription(__('admin/front.edit.description'));
        $mayChange = $this->shareFrontPageEditability();

        $frontPage = FrontPage::findByType('main_content');

        // Redirect to front page master (list) if content does not exist
        if (! $frontPage) {
            return redirect()->route('admin.front.index');
        }

        $languages = config('language.languages', []);

        // Editor type labels
        $editorTypeLabel = __($frontPage->editor_type->translationKey());

        // If file-based, load content from file
        $body = $frontPage->content;
        if ($frontPage->storage_type === ContentStorageType::FILE) {
            $fileContents = $this->contentService->loadFromFile(
                'main_content',
                $frontPage->lang,
                $frontPage->editor_type->slug()
            );
            if ($fileContents !== null) {
                $body = $fileContents;
            }
        }

        // Load JS/CSS content as well when using HTML editor. Like the body,
        // a file-stored page edits its files: the working copy.
        $isHtmlEditor = $frontPage->editor_type === ContentEditorType::HTML;
        $customJs = null;
        $customCss = null;
        $publisher = app(FileContentPublisher::class);
        if ($isHtmlEditor) {
            if ($frontPage->storage_type === ContentStorageType::FILE) {
                $files = $publisher->readFiles($frontPage);
                $customJs = $files['custom_js'] ?? null;
                $customCss = $files['custom_css'] ?? null;
            } else {
                $customJs = $this->contentService->getJsContent($frontPage, $frontPage->lang);
                $customCss = $this->contentService->getCssContent($frontPage, $frontPage->lang);
            }
        }

        // Changes made to the files outside the admin that are not published
        $publisher->check($frontPage);
        $diffPresenter = new RevisionDiffPresenter();
        $fileChanges = [];
        foreach ($publisher->pendingChanges($frontPage) as $part => $change) {
            $fileChanges[$part] = $diffPresenter->buildSideBySide($change['published'], $change['file']);
        }
        $this->viewParams['fileChanges'] = $fileChanges;
        // The form is not offered until the change is applied or discarded
        // (#1386); update() refuses a save that arrives anyway.
        $this->viewParams['editLocked'] = $fileChanges !== [];
        $this->viewParams['canPublishFile'] = $mayChange && AdminHelper::canEditMenu('front.edit');

        $this->viewParams['frontPage'] = $frontPage;
        $this->viewParams['body'] = old('content', $body);
        $this->viewParams['customJs'] = old('custom_js', $customJs);
        $this->viewParams['customCss'] = old('custom_css', $customCss);
        $this->viewParams['isHtmlEditor'] = $isHtmlEditor;
        // An HTML front page is script-capable, so only ADMIN and above may
        // change it. The update action refuses the save; this keeps the
        // editor from presenting fields whose contents would be discarded.
        $this->viewParams['mayAuthorScripts'] = ScriptAuthoringPolicy::canAuthorScripts(
            Auth::guard('member')->user()
        );
        $this->viewParams['editorType'] = $frontPage->editor_type->slug();
        $this->viewParams['editorTypeLabel'] = $editorTypeLabel;
        $this->viewParams['editorTypeIcon'] = $frontPage->editor_type->iconClass();
        $this->viewParams['editorTypeColor'] = $frontPage->editor_type->iconColor();
        $this->viewParams['editorTypeDescription'] = __($frontPage->editor_type->descriptionKey());
        $this->viewParams['langCode'] = $frontPage->lang;
        $this->viewParams['langName'] = $languages[$frontPage->lang] ?? $frontPage->lang;
        $guiEditorInfo = ContentEditorPresenter::guiEditorInfo();
        $isGuiEditor = $frontPage->editor_type === ContentEditorType::GUI;

        $this->viewParams['storageOptions'] = ContentStorageType::optionsWithDescription();
        $this->viewParams['storageType'] = old('storage_type', $frontPage->storage_type->slug());
        $this->viewParams['fileStorageBasePath'] = 'storage/app/private/'.$this->contentService->getBasePath();
        $this->viewParams['isGuiEditor'] = $isGuiEditor;
        $this->viewParams['guiEditorInfo'] = $guiEditorInfo;
        $this->viewParams['guiEditorAssetHtml'] = $guiEditorInfo ? ContentEditorPresenter::editorAssetHtml($guiEditorInfo) : '';
        $this->viewParams['previewUrl'] = route('admin.front.preview');
        $this->viewParams['previewFrameUrl'] = route('admin.front.preview-frame');
        $this->viewParams['newTabPreviewUrl'] = route('admin.front.preview-page');
        $this->viewParams['editorTypeValue'] = $frontPage->editor_type->slug();

        return view('admin::front/edit', $this->viewParams);
    }

    /**
     * Preview frame for iframe (display front page with theme layout)
     *
     * Loaded in iframe within admin panel edit screen
     * Display with the same appearance as front page using theme's layouts.app,
     * and update content in real-time via postMessage
     */
    public function previewFrame(Request $request): View
    {
        // Override CSP frame-ancestors to 'self' (allow iframe embedding)
        request()->attributes->set('csp_frame_ancestors_self', true);

        // The frame renders the theme's real front-page partials, so a site
        // that shows an inquiry form on the front page draws the form here
        // too -- CAPTCHA widget included. This preview is never submitted, so
        // that widget would never be verified, and drawing it is not free:
        // the provider's script loads, reaches a third party, and asks for a
        // font the CSP does not allow, which the browser then reports. The
        // frame re-renders on every change the editor makes, so all of it is
        // paid again each time.
        //
        // Suppression is for the rendering only. Verification keeps asking
        // CaptchaHelper::shouldShowCaptcha(), so a preview route that really
        // does submit still verifies -- which is why this is opt-in from the
        // renderer rather than inferred from the route name. See #1152.
        CaptchaHelper::markPreviewRender();

        // Load theme settings (same logic as FrontController)
        $themeSettings = $this->loadThemeSettingsForPreview();

        // Get and render initial front page content
        $frontPage = FrontPage::findByType('main_content');
        $initialRenderedContent = '';
        $hasCustomCss = false;
        $hasCustomJs = false;
        $customAssetVersion = 0;

        if ($frontPage) {
            $rawContent = $this->contentService->getContent($frontPage, $frontPage->lang);
            if ($rawContent) {
                $initialRenderedContent = $this->previewService->render($rawContent, $frontPage->editor_type);
            }

            // Mirror FrontWelcomeController: HTML editor serves JS/CSS via separate routes.
            $customJs = '';
            $customCss = '';
            if ($frontPage->editor_type === ContentEditorType::HTML) {
                $customJs = (string) $this->contentService->getJsContent($frontPage, $frontPage->lang);
                $customCss = (string) $this->contentService->getCssContent($frontPage, $frontPage->lang);
                $hasCustomJs = $customJs !== '';
                $hasCustomCss = $customCss !== '';
            }

            $customAssetVersion = \App\Http\Controllers\Front\FrontWelcomeController::customAssetVersion($frontPage, $customCss, $customJs);
        }

        return view('themes::admin.preview-frame', [
            'themeSettings' => $themeSettings,
            'initialRenderedContent' => $initialRenderedContent,
            'hasCustomCss' => $hasCustomCss,
            'hasCustomJs' => $hasCustomJs,
            'customAssetVersion' => $customAssetVersion,
            // Bare mode: render front content only, omit hero/contact (used when
            // embedded inside another preview that already mocks those sections).
            'bareContent' => $request->boolean('bare'),
        ]);
    }

    /**
     * Load theme settings for preview frame
     */
    protected function loadThemeSettingsForPreview(): object
    {
        try {
            $activeThemeId = app(\App\Services\Theme\EnabledThemeLookup::class)->currentId();

            if (! $activeThemeId) {
                return (object) [];
            }

            $theme = \Illuminate\Support\Facades\DB::table('themes')->find($activeThemeId);
            if (! $theme) {
                return (object) [];
            }

            $settingsTableName = 'thm_'.strtolower(str_replace('-', '_', $theme->slug)).'_settings';

            $settings = \Illuminate\Support\Facades\DB::table($settingsTableName)
                ->get()
                ->pluck('value', 'name');

            return (object) $settings->toArray();
        } catch (\Exception $e) {
            return (object) [];
        }
    }

    /**
     * Return preview HTML for content being edited (AJAX)
     */
    public function preview(Request $request): JsonResponse
    {
        $content = (string) $request->input('content');
        $editorTypeSlug = $request->input('editor_type', 'html');

        $renderedHtml = $this->previewService->renderFromSlug($content, $editorTypeSlug);

        return response()->json(['html' => $renderedHtml]);
    }

    /**
     * Full-page preview of the front page as the form now describes it,
     * saved or not, for the sidebar's "Preview" button. The browser's
     * new-tab preview form (window.Dixlase.newTabPreview) posts the editor
     * form here, and the rendered page comes back in the opened tab. The
     * stored front page is not read, and nothing is written. The theme's
     * preview layout is used, so every interactive element is disabled, and
     * the custom CSS / JS are inlined from the form (not the saved copy).
     */
    public function previewForm(Request $request): Response
    {
        $editorType = ContentEditorType::tryFromSlug((string) $request->input('editor_type', 'html'))
            ?? ContentEditorType::HTML;
        $content = (string) $request->input('content', '');
        $initialRenderedContent = $this->previewService->render($content, $editorType);

        // HTML is script-capable, so the member must have authoring rights
        // for the custom JS / CSS to be included. Mirrors the update action.
        $canAuthorScripts = ScriptAuthoringPolicy::canAuthorScripts(Auth::guard('member')->user());
        $isHtmlEditor = $editorType === ContentEditorType::HTML;
        $inlineCustomCss = ($isHtmlEditor && $canAuthorScripts) ? (string) $request->input('custom_css', '') : '';
        $inlineCustomJs = ($isHtmlEditor && $canAuthorScripts) ? (string) $request->input('custom_js', '') : '';

        return response()
            ->view('admin::front/preview-form-frame', [
                'themeSettings' => $this->loadThemeSettingsForPreview(),
                'initialRenderedContent' => $initialRenderedContent,
                // The route-based custom-style / custom-script links read the
                // stored page. For a form preview those point at the saved
                // copy, so this branch inlines the form CSS / JS instead.
                'hasCustomCss' => false,
                'hasCustomJs' => false,
                'customAssetVersion' => 0,
                'bareContent' => false,
                'inlineCustomCss' => $inlineCustomCss,
                'inlineCustomJs' => $inlineCustomJs,
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store, private');
    }

    /**
     * Save front page edits
     */
    public function update(AdminFrontEditUpdateRequest $request): RedirectResponse
    {
        $frontPage = FrontPage::findByType('main_content');
        if (! $frontPage) {
            return redirect()->route('admin.front.index');
        }

        // While the files hold a change made outside the admin, a save would
        // take that change in unreviewed (the editor was loaded from the
        // files) or throw it away (a tab opened before the change). The
        // change is applied or discarded first (#1386).
        $publisher = app(FileContentPublisher::class);
        $publisher->check($frontPage);
        if ($publisher->pendingChanges($frontPage) !== []) {
            return redirect()
                ->route('admin.front.edit')
                ->with('error', __('common.file_changes.save_blocked'));
        }

        $actor = new MemberActor(AdminHelper::getMember());
        $result = (new UpdateFrontPageAction($frontPage, $this->contentService, app(FrontPageRevisionService::class)))->execute($actor, $request->validated());

        if (! $result->success) {
            return redirect()
                ->route('admin.front.edit')
                ->withInput()
                ->with('error', $result->message);
        }

        return redirect()
            ->route('admin.front.edit')
            ->with('success', __('admin/front.edit.save_success'));
    }

    /**
     * Publish the changes made to the front page's files
     */
    public function publishFile(): RedirectResponse
    {
        $frontPage = FrontPage::findByType('main_content');
        if (! $frontPage) {
            return redirect()->route('admin.front.index');
        }

        $actor = new MemberActor(AdminHelper::getMember());
        $result = (new PublishFileContentAction($frontPage, Permission::SETTINGS_BASE, app(FileContentPublisher::class)))
            ->execute($actor, []);

        return redirect()
            ->route('admin.front.edit')
            ->with($result->success ? 'success' : 'error', $result->success
                ? __('admin/front.edit.publish_file_success')
                : $result->message);
    }

    /**
     * Discard the changes made to the front page's files
     *
     * Writes the published copy back to the files; the site does not change.
     */
    public function discardFile(): RedirectResponse
    {
        $frontPage = FrontPage::findByType('main_content');
        if (! $frontPage) {
            return redirect()->route('admin.front.index');
        }

        $actor = new MemberActor(AdminHelper::getMember());
        $result = (new DiscardFileContentAction($frontPage, Permission::SETTINGS_BASE, app(FileContentPublisher::class)))
            ->execute($actor, []);

        return redirect()
            ->route('admin.front.edit')
            ->with($result->success ? 'success' : 'error', $result->success
                ? __('admin/front.edit.discard_file_success')
                : $result->message);
    }

    /**
     * Reset front page (delete records + delete files)
     */
    public function destroy(): RedirectResponse
    {
        $frontPage = FrontPage::findByType('main_content');

        if ($frontPage) {
            $actor = new MemberActor(AdminHelper::getMember());
            (new DeleteFrontPageAction($frontPage, $this->contentService))->execute($actor, []);
        }

        return redirect()
            ->route('admin.front.index')
            ->with('success', __('admin/front.index.reset_success'));
    }

    /**
     * Front page settings screen
     */
    public function settings(): View
    {
        $this->shareFrontPageEditability();

        $this->viewParams['publishMode'] = ContentPublishMode::fromSetting(
            $this->frontSettingRepository->get(FrontPage::PUBLISH_MODE_SETTING)
        )->value;
        // "Show on file save" is not offered where it would have no effect
        $fileSaveSelectable = AdminFrontSettingsUpdateRequest::fileSaveModeSelectable();
        $this->viewParams['publishModeOptions'] = array_map(
            static fn (array $option): array => $option['value'] === ContentPublishMode::FILE_SAVE->value && ! $fileSaveSelectable
                ? $option + ['disabled' => true]
                : $option,
            ContentPublishMode::options(),
        );
        $this->viewParams['schedulerRunning'] = app(FileContentPublisher::class)->schedulerRunning();
        $this->viewParams['fileSaveModeAvailable'] = FileContentPublisher::fileSaveModeAvailable();

        $this->viewParams['frontPageDisplay'] = (string) $this->siteSettingRepository->get(
            FrontPageDisplayResolver::SETTING_KEY,
            FrontPageDisplayResolver::MODE_THEME,
        );
        $this->viewParams['frontPageDisplayOptions'] = [
            FrontPageDisplayResolver::MODE_THEME => __('admin/front.settings.front_page_display_theme'),
            FrontPageDisplayResolver::MODE_FORBIDDEN => __('admin/front.settings.front_page_display_forbidden'),
        ] + app(FrontPageDisplayResolver::class)->availableProviders();

        return view('admin::front/settings', $this->viewParams);
    }

    /**
     * Save front page settings
     */
    public function updateSettings(AdminFrontSettingsUpdateRequest $request): RedirectResponse
    {
        $actor = new MemberActor(AdminHelper::getMember());

        $validated = $request->validated();

        UpdateSettingsAction::make(
            repository: $this->frontSettingRepository,
            settingsPage: 'front.settings',
            settingKeys: [FrontPage::PUBLISH_MODE_SETTING],
            writeCallback: function ($repo, $data) {
                $repo->setMultiple([
                    FrontPage::PUBLISH_MODE_SETTING => $data['publish_mode'],
                ]);
            },
        )->execute($actor, $validated);

        // The front-page display mode is a per-site setting (read by
        // FrontPageDisplayResolver), so it is written through the site-setting
        // repository in its own audited change.
        UpdateSettingsAction::make(
            repository: $this->siteSettingRepository,
            settingsPage: 'front.settings',
            settingKeys: [FrontPageDisplayResolver::SETTING_KEY],
            writeCallback: function ($repo, $data) {
                $repo->setMultiple([
                    FrontPageDisplayResolver::SETTING_KEY => $data['front_page_display'],
                ]);
            },
        )->execute($actor, $validated);

        return redirect()->route('admin.front.settings')
            ->with('success', __('admin/front.settings.settings_updated'));
    }

    /**
     * Build template data (for Alpine.js)
     *
     * @return array<string, array<string, array{content: string}>>
     */
    private function buildTemplateData(): array
    {
        $languages = array_keys(config('language.languages', []));
        $templates = [];

        foreach ($languages as $lang) {
            $templates[$lang] = [
                'markdown' => [
                    'content' => trans('admin/front/templates.main_content.content_markdown', [], $lang),
                ],
                'html' => [
                    'content' => trans('admin/front/templates.main_content.content_html', [], $lang),
                    'custom_css' => trans('admin/front/templates.main_content.content_css', [], $lang),
                    'custom_js' => trans('admin/front/templates.main_content.content_js', [], $lang),
                ],
            ];
        }

        return $templates;
    }
}
