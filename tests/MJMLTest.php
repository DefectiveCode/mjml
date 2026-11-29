<?php

declare(strict_types=1);

namespace DefectiveCode\MJML\Tests;

use Exception;
use Mockery\MockInterface;
use Illuminate\Support\Arr;
use DefectiveCode\MJML\MJML;
use DefectiveCode\MJML\Config;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\Test;
use DefectiveCode\MJML\ValidationLevel;
use DefectiveCode\MJML\Exceptions\RenderException;
use DefectiveCode\MJML\Facades\MJML as MJMLFacade;
use Illuminate\Support\Facades\Facade as LaravelFacade;

class MJMLTest extends TestCase
{
    protected string $validMjml = <<<'MJML'
        <mjml>
            <mj-body>
                <mj-section>
                    <mj-column>
                        <mj-text>
                            Hello World!
                        </mj-text>
                    </mj-column>
                </mj-section>
            </mj-body>
        </mjml>
    MJML;

    protected string $invalidMjml = '<mjml><mj-body><mj-column></mjml></mj-body>';

    #[Test]
    public function itPassesTheMjmlToTheMJMLBinary(): void
    {
        $mjml = $this->mockShellCall();

        $mjml->shouldReceive('exec')
            ->once()
            ->with($this->validMjml, (new Config)->toJson())
            ->andReturn([
                '<html></html>',
                0,
            ]);

        $mjml->render($this->validMjml);
    }

    #[Test]
    public function itPassesLargeMjmlToTheMJMLBinaryUnchanged(): void
    {
        $largeMjml = $this->largeMjml();
        $mjml = $this->mockShellCall();

        $mjml->shouldReceive('exec')
            ->once()
            ->with($largeMjml, (new Config)->toJson())
            ->andReturn([
                '<html></html>',
                0,
            ]);

        $mjml->render($largeMjml);
    }

    #[Test]
    public function itPassesTheConfigToTheMJMLBinary(): void
    {
        $mjml = $this->mockShellCall();

        $mjml->shouldReceive('exec')
            ->once()
            ->withArgs(fn (string $input, string $options): bool => $options === (new Config)->toJson())
            ->andReturn([
                '<html></html>',
                0,
            ]);

        $mjml->render($this->validMjml);
    }

    #[Test]
    public function itThrowsAnExceptionIfExitCodeIsGreaterThan0(): void
    {
        $mjml = $this->mockShellCall();

        $mjml->shouldReceive('exec')
            ->once()
            ->withArgs(fn (string $input, string $options): bool => $options === (new Config)->toJson())
            ->andReturn([
                'ValidationError: Attribute PII-MARKER-7731 is illegal',
                2,
            ]);

        try {
            $mjml->render($this->validMjml);
            $this->fail('A render exception was not thrown.');
        } catch (RenderException $exception) {
            $this->assertInstanceOf(Exception::class, $exception);
            $this->assertSame('MJML failed to render with exit code 2.', $exception->getMessage());
            $this->assertSame('ValidationError: Attribute PII-MARKER-7731 is illegal', $exception->getOutput());
            $this->assertSame(2, $exception->getExitCode());
        }
    }

    #[Test]
    public function itValidatesMjmlStrictlyAndRestoresTheValidationLevel(): void
    {
        $mjml = $this->mockShellCall();

        $mjml->shouldReceive('exec')
            ->once()
            ->withArgs(fn (string $input, string $options): bool => str_contains($options, '"validationLevel":"strict"'))
            ->andReturn([
                '<html></html>',
                0,
            ]);

        $this->assertTrue($mjml->isValid($this->validMjml));
        $this->assertSame(ValidationLevel::soft, $mjml->getConfig()->validationLevel);
    }

    #[Test]
    public function itReturnsFalseForValidationErrors(): void
    {
        $mjml = $this->mockShellCall();

        $mjml->shouldReceive('exec')
            ->once()
            ->andReturn([
                'ValidationError: mj-column cannot be used inside mj-body',
                1,
            ]);

        $this->assertFalse($mjml->isValid($this->invalidMjml));
        $this->assertSame(ValidationLevel::soft, $mjml->getConfig()->validationLevel);
    }

    #[Test]
    public function itRethrowsErrorsThatAreNotValidationErrors(): void
    {
        $mjml = $this->mockShellCall((new Config)->validationLevel(ValidationLevel::skip));

        $mjml->shouldReceive('exec')
            ->once()
            ->andReturn([
                'Malformed MJML',
                1,
            ]);

        $this->assertThrows(fn () => $mjml->isValid($this->invalidMjml), RenderException::class, 'MJML failed to render with exit code 1.');
        $this->assertSame(ValidationLevel::skip, $mjml->getConfig()->validationLevel);
    }

    #[Test]
    public function itGivesEachFacadeCallAFreshRenderer(): void
    {
        MJMLFacade::beautify()->minify();

        $this->assertFalse(MJMLFacade::getConfig()->beautify);
        $this->assertFalse(MJMLFacade::getConfig()->minify);
    }

    #[Test]
    public function itRegistersTheFacadeAliasForAnExistingClass(): void
    {
        $alias = Arr::string(File::json(__DIR__.'/../composer.json'), 'extra.laravel.aliases.MJML');

        $this->assertTrue(is_subclass_of($alias, LaravelFacade::class));
        $this->assertSame(MJMLFacade::class, $alias);
    }

    #[Test]
    public function itDeletesItsTempFilesAfterRendering(): void
    {
        $tempFiles = fn (): array => File::glob(sys_get_temp_dir().'/mjml_{input,output}*', GLOB_BRACE);
        $before = $tempFiles();

        rescue(fn () => (new MJML)->render($this->validMjml), report: false);
        rescue(fn () => (new MJML)->render($this->largeMjml()), report: false);

        $this->assertSame($before, $tempFiles());
    }

    #[Test]
    public function itReturnsTheConfig(): void
    {
        $mjml = new MJML;

        $this->assertInstanceOf(Config::class, $mjml->getConfig());
    }

    #[Test]
    public function itSetsTheConfig(): void
    {
        $config = new Config;
        $config->minify();

        $mjml = $this->mockShellCall();

        $mjml->shouldReceive('exec')
            ->once()
            ->withArgs(fn (string $input, string $options): bool => $options === (new Config)->toJson())
            ->andReturn([
                '<html></html>',
                0,
            ]);

        $mjml->render($this->validMjml);
    }

    #[Test]
    public function itForwardsCallsToTheConfigObject(): void
    {
        $mjml = new MJML;
        $mjml->minify()->beautify()->removeComments()->includePath('/tmp/includes');

        $this->assertTrue($mjml->getConfig()->minify);
        $this->assertTrue($mjml->getConfig()->beautify);
        $this->assertFalse($mjml->getConfig()->keepComments);
        $this->assertSame('/tmp/includes', $mjml->getConfig()->includePath);
    }

    /** @return MJML&MockInterface */
    protected function mockShellCall(?Config $config = null): MockInterface
    {
        $mjml = $this->partialMock(MJML::class);
        $mjml->shouldAllowMockingProtectedMethods();

        $mjml->setConfig($config ?? new Config);

        return $mjml;
    }

    protected function largeMjml(): string
    {
        return $this->mjmlWrapper(str_repeat('Hello World ', 10000));
    }

    protected function mjmlWrapper(string $content): string
    {
        return '<mjml><mj-body><mj-section><mj-column><mj-text>'.$content.'</mj-text></mj-column></mj-section></mj-body></mjml>';
    }

    #[Test]
    public function itMinifiesHtmlWhenEnabled(): void
    {
        $mjml = $this->mockShellCall();

        $mjml->shouldReceive('exec')
            ->once()
            ->andReturn([
                '  <html>    <body>   <p>Hello   world</p>   </body>    </html>  ',
                0,
            ]);

        $result = $mjml->minify()->render($this->validMjml);

        $this->assertSame('<html> <body> <p>Hello world</p> </body> </html>', $result);
    }

    #[Test]
    public function itPreservesWordSeparatorsBetweenInlineTagsWhenMinifying(): void
    {
        $mjml = $this->mockShellCall();

        $mjml->shouldReceive('exec')
            ->once()
            ->andReturn([
                "<p><em>Starts</em> \n  <a href=\"https://example.com\">here</a></p><p><strong>RS</strong><em>VP</em></p>",
                0,
            ]);

        $result = $mjml->minify()->render($this->validMjml);

        $this->assertSame('<p><em>Starts</em> <a href="https://example.com">here</a></p><p><strong>RS</strong><em>VP</em></p>', $result);
    }

    #[Test]
    public function itKeepsCommentsWhenMinifyingByDefault(): void
    {
        $mjml = $this->mockShellCall();

        $mjml->shouldReceive('exec')
            ->once()
            ->andReturn([
                '<html><!-- This is a comment --><body><p>Hello</p></body></html>',
                0,
            ]);

        $result = $mjml->minify()->render($this->validMjml);

        $this->assertStringContainsString('<!-- This is a comment -->', $result);
    }

    #[Test]
    public function itRemovesCommentsWhenRemoveCommentsIsCalled(): void
    {
        $mjml = $this->mockShellCall();

        $mjml->shouldReceive('exec')
            ->once()
            ->andReturn([
                '<html><!-- This is a comment --><body><p>Hello</p></body></html>',
                0,
            ]);

        $result = $mjml->minify()->removeComments()->render($this->validMjml);

        $this->assertStringNotContainsString('This is a comment', $result);
    }

    #[Test]
    public function itRemovesCommentsThatComeBeforeOutlookConditionals(): void
    {
        $mjml = $this->mockShellCall();

        $mjml->shouldReceive('exec')
            ->once()
            ->andReturn([
                '<html><!-- First comment --><p>Hello</p><!--[if mso]><table><![endif]--><!-- Second comment --><!--[if !mso]><!--><div>Content</div><!--<![endif]--></html>',
                0,
            ]);

        $result = $mjml->minify()->removeComments()->render($this->validMjml);

        $this->assertSame('<html><p>Hello</p><!--[if mso]><table><![endif]--><!--[if !mso]><!--><div>Content</div><!--<![endif]--></html>', $result);
    }

    #[Test]
    public function itRemovesCommentsInsideRevealedConditionalsWithoutRemovingTheirContent(): void
    {
        $mjml = $this->mockShellCall();

        $mjml->shouldReceive('exec')
            ->once()
            ->andReturn([
                '<html><!--[if !mso]><!--><p>Hello</p><!-- draft --><!--<![endif]--><!--[if !mso]><!-- --><p>World</p><!-- note --><!--<![endif]--></html>',
                0,
            ]);

        $result = $mjml->minify()->removeComments()->render($this->validMjml);

        $this->assertSame('<html><!--[if !mso]><!--><p>Hello</p><!--<![endif]--><!--[if !mso]><!-- --><p>World</p><!--<![endif]--></html>', $result);
    }

    #[Test]
    public function itPreservesOutlookMsoConditional(): void
    {
        $mjml = $this->mockShellCall();

        $mjml->shouldReceive('exec')
            ->once()
            ->andReturn([
                '<html><!--[if mso]><table><tr><td><![endif]--><p>Hello</p><!--[if mso]></td></tr></table><![endif]--></html>',
                0,
            ]);

        $result = $mjml->minify()->removeComments()->render($this->validMjml);

        $this->assertStringContainsString('<!--[if mso]>', $result);
        $this->assertStringContainsString('<![endif]-->', $result);
    }

    #[Test]
    public function itPreservesOutlookNotMsoConditional(): void
    {
        $mjml = $this->mockShellCall();

        $mjml->shouldReceive('exec')
            ->once()
            ->andReturn([
                '<html><!--[if !mso]><div class="mobile-only"><![endif]--><p>Hello</p><!--[if !mso]></div><![endif]--></html>',
                0,
            ]);

        $result = $mjml->minify()->removeComments()->render($this->validMjml);

        $this->assertStringContainsString('<!--[if !mso]>', $result);
    }

    #[Test]
    public function itPreservesOutlookGteMsoConditional(): void
    {
        $mjml = $this->mockShellCall();

        $mjml->shouldReceive('exec')
            ->once()
            ->andReturn([
                '<html><!--[if gte mso 9]><xml><o:OfficeDocumentSettings></o:OfficeDocumentSettings></xml><![endif]--></html>',
                0,
            ]);

        $result = $mjml->minify()->removeComments()->render($this->validMjml);

        $this->assertStringContainsString('<!--[if gte mso 9]>', $result);
    }

    #[Test]
    public function itPreservesOutlookLteMsoConditional(): void
    {
        $mjml = $this->mockShellCall();

        $mjml->shouldReceive('exec')
            ->once()
            ->andReturn([
                '<html><!--[if lte mso 11]><style>.outlook-fix { width: 100%; }</style><![endif]--></html>',
                0,
            ]);

        $result = $mjml->minify()->removeComments()->render($this->validMjml);

        $this->assertStringContainsString('<!--[if lte mso 11]>', $result);
    }

    #[Test]
    public function itPreservesOutlookMsoOrIeConditional(): void
    {
        $mjml = $this->mockShellCall();

        $mjml->shouldReceive('exec')
            ->once()
            ->andReturn([
                '<html><!--[if (gte mso 9)|(IE)]><table><tr><td><![endif]--><p>Hello</p><!--[if (gte mso 9)|(IE)]></td></tr></table><![endif]--></html>',
                0,
            ]);

        $result = $mjml->minify()->removeComments()->render($this->validMjml);

        $this->assertStringContainsString('<!--[if (gte mso 9)|(IE)]>', $result);
    }

    #[Test]
    public function itPreservesOutlookMsoPipeIeConditional(): void
    {
        $mjml = $this->mockShellCall();

        $mjml->shouldReceive('exec')
            ->once()
            ->andReturn([
                '<html><!--[if mso | IE]><table role="presentation"><![endif]--><p>Hello</p><!--[if mso | IE]></table><![endif]--></html>',
                0,
            ]);

        $result = $mjml->minify()->removeComments()->render($this->validMjml);

        $this->assertStringContainsString('<!--[if mso | IE]>', $result);
    }

    #[Test]
    public function itPreservesDownlevelHiddenConditional(): void
    {
        $mjml = $this->mockShellCall();

        $mjml->shouldReceive('exec')
            ->once()
            ->andReturn([
                '<html><!--[if !mso]><!--><div class="non-outlook">Content</div><!--<![endif]--></html>',
                0,
            ]);

        $result = $mjml->minify()->removeComments()->render($this->validMjml);

        $this->assertStringContainsString('<!--[if !mso]><!-->', $result);
        $this->assertStringContainsString('<!--<![endif]-->', $result);
    }

    #[Test]
    public function itPreservesOutlookGtMsoConditional(): void
    {
        $mjml = $this->mockShellCall();

        $mjml->shouldReceive('exec')
            ->once()
            ->andReturn([
                '<html><!--[if gt mso 15]><style>.new-outlook { display: block; }</style><![endif]--></html>',
                0,
            ]);

        $result = $mjml->minify()->removeComments()->render($this->validMjml);

        $this->assertStringContainsString('<!--[if gt mso 15]>', $result);
    }

    #[Test]
    public function itPreservesOutlookLtMsoConditional(): void
    {
        $mjml = $this->mockShellCall();

        $mjml->shouldReceive('exec')
            ->once()
            ->andReturn([
                '<html><!--[if lt mso 12]><style>.old-outlook { display: block; }</style><![endif]--></html>',
                0,
            ]);

        $result = $mjml->minify()->removeComments()->render($this->validMjml);

        $this->assertStringContainsString('<!--[if lt mso 12]>', $result);
    }

    #[Test]
    public function itPreservesIeVersionConditional(): void
    {
        $mjml = $this->mockShellCall();

        $mjml->shouldReceive('exec')
            ->once()
            ->andReturn([
                '<html><!--[if IE 9]><link rel="stylesheet" href="ie9.css"><![endif]--></html>',
                0,
            ]);

        $result = $mjml->minify()->removeComments()->render($this->validMjml);

        $this->assertStringContainsString('<!--[if IE 9]>', $result);
    }

    #[Test]
    public function itDoesNotMinifyWhenDisabled(): void
    {
        $mjml = $this->mockShellCall();

        $mjml->shouldReceive('exec')
            ->once()
            ->andReturn([
                '<html>    <body>   <p>Hello</p>   </body>    </html>',
                0,
            ]);

        $result = $mjml->minify(false)->render($this->validMjml);

        $this->assertStringContainsString('    ', $result);
    }
}
