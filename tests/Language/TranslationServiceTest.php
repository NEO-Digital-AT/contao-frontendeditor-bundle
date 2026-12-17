<?php

declare(strict_types=1);

namespace Neo\FrontendEditorBundle\Tests\Language;

use Neo\BasicBundle\Translation\AiTranslator;
use Neo\BasicBundle\Translation\AzureTranslator;
use Neo\BasicBundle\Translation\DeepLTranslator;
use Neo\BasicBundle\Translation\TranslationException;
use Neo\FrontendEditorBundle\Language\TranslationService;
use Neo\FrontendEditorBundle\Settings;
use Neo\FrontendEditorBundle\Tests\Support\TestDatabase;
use Neo\FrontendEditorBundle\Tests\Support\TranslationServices;
use PHPUnit\Framework\TestCase;

final class TranslationServiceTest extends TestCase
{
    public function testWithoutAnyAccessThereIsNoService(): void
    {
        $service = $this->service(new TranslationServices());

        $this->assertSame('', $service->service());
        $this->assertFalse($service->isReady());

        $this->expectException(TranslationException::class);
        $service->translator();
    }

    public function testWithoutChoiceTheFirstServiceWithAccess(): void
    {
        $service = $this->service(new TranslationServices(['deepl_key' => 'deepl-key:fx', 'azure_translator_key' => 'azure-key']));

        $this->assertSame('azure', $service->service());
        $this->assertTrue($service->isReady());
        $this->assertInstanceOf(AzureTranslator::class, $service->translator());
    }

    public function testTheChosenServiceCountsEvenWithoutAccess(): void
    {
        $service = $this->service(new TranslationServices(['azure_translator_key' => 'azure-key']), ['translation_service' => 'deepl']);

        $this->assertSame('deepl', $service->service());
        $this->assertInstanceOf(DeepLTranslator::class, $service->translator());
        // DeepL has no key: no proposal can be requested.
        $this->assertFalse($service->isReady());
    }

    public function testTheLanguageModelNeedsAModel(): void
    {
        $services = new TranslationServices(['ai_api_key' => 'ai-key']);

        $withoutModel = $this->service($services, ['translation_service' => 'ai']);
        $this->assertFalse($withoutModel->isReady());

        $withModel = $this->service($services, ['translation_service' => 'ai', 'translation_model' => 'provider/translation-model']);
        $this->assertTrue($withModel->isReady());
        $translator = $withModel->translator();
        $this->assertInstanceOf(AiTranslator::class, $translator);
        $this->assertSame('provider/translation-model', $translator->model());
    }

    public function testAnUnknownChoiceFallsBackToTheFirstWithAccess(): void
    {
        $this->assertSame('ai', $this->service(new TranslationServices(['ai_api_key' => 'ai-key']), ['translation_service' => 'babelfish'])->service());
    }

    /**
     * What the editor's note names when no translation can be requested: the
     * key on "Access keys and licences" or the settings of the editor.
     */
    public function testWhatIsMissingBeforeTranslating(): void
    {
        $this->assertSame('access', $this->service(new TranslationServices())->missing(), 'no key at all');
        $this->assertSame('access', $this->service(new TranslationServices(['azure_translator_key' => 'azure-key']), ['translation_service' => 'deepl'])->missing(), 'the chosen service has no key');
        $this->assertSame('settings', $this->service(new TranslationServices(['ai_api_key' => 'ai-key']), ['translation_service' => 'ai'])->missing(), 'the language model has no model');
        $this->assertSame('', $this->service(new TranslationServices(['deepl_key' => 'deepl-key:fx']))->missing(), 'ready');
    }

    /** @param array<string, string> $settings */
    private function service(TranslationServices $services, array $settings = []): TranslationService
    {
        $db = TestDatabase::create(Settings::TABLE);

        if ([] !== $settings) {
            $db->insert(Settings::TABLE, $settings);
        }

        return new TranslationService(new Settings($db), $services->translators);
    }
}
