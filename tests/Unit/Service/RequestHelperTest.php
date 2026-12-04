<?php declare(strict_types=1);

namespace Danilovl\HelperUtils\Tests\Unit\Service;

use Danilovl\HelperUtils\Service\RequestHelper;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\{
    Request,
    RequestStack
};

/**
 * Uses real Request objects: since Symfony 8.2 "headers" and "attributes" are property hooks, so a Request mock ignores them.
 */
final class RequestHelperTest extends TestCase
{
    private const string MOBILE_USER_AGENT = 'Mozilla/5.0 (iPhone; CPU iPhone OS 10_3_1 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/10.0 Mobile/14E304 Safari/602.1';

    private const string DESKTOP_USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/58.0.3029.110 Safari/537.36';

    private RequestStack $requestStack;

    private RequestHelper $helper;

    protected function setUp(): void
    {
        $this->requestStack = new RequestStack;
        $this->helper = new RequestHelper($this->requestStack);
    }

    public function testGetCurrentRequest(): void
    {
        $request = $this->pushRequest();

        self::assertSame($request, $this->helper->getCurrentRequest());
    }

    public function testGetClientIp(): void
    {
        $this->pushRequest(server: ['REMOTE_ADDR' => '127.0.0.1']);

        self::assertSame('127.0.0.1', $this->helper->getClientIp());
    }

    public function testIsAjax(): void
    {
        $this->pushRequest(server: ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);

        self::assertTrue($this->helper->isAjax());
    }

    public function testIsMobile(): void
    {
        $this->pushRequest(server: ['HTTP_USER_AGENT' => self::MOBILE_USER_AGENT]);

        self::assertTrue($this->helper->isMobile());
    }

    public function testDesktopIsNotMobile(): void
    {
        $this->pushRequest(server: ['HTTP_USER_AGENT' => self::DESKTOP_USER_AGENT]);

        self::assertFalse($this->helper->isMobile());
    }

    public function testGetReferer(): void
    {
        $this->pushRequest(server: ['HTTP_REFERER' => 'https://example.com']);

        self::assertSame('https://example.com', $this->helper->getReferer());
    }

    public function testGetAcceptedLanguage(): void
    {
        $this->pushRequest(server: ['HTTP_ACCEPT_LANGUAGE' => 'en']);

        self::assertSame('en', $this->helper->getAcceptedLanguage());
    }

    public function testGetCurrentUrl(): void
    {
        $this->pushRequest('https://example.com/path?query=1');

        self::assertSame('https://example.com/path?query=1', $this->helper->getCurrentUrl(true));
        self::assertSame('https://example.com/path', $this->helper->getCurrentUrl(false));
    }

    public function testGetRouteName(): void
    {
        $request = $this->pushRequest();
        $request->attributes->set('_route', 'app_homepage');

        self::assertSame('app_homepage', $this->helper->getRouteName());
    }

    public function testNoRequestGivesDefaults(): void
    {
        self::assertNull($this->helper->getCurrentRequest());
        self::assertNull($this->helper->getClientIp());
        self::assertFalse($this->helper->isAjax());
        self::assertFalse($this->helper->isMobile());
        self::assertNull($this->helper->getReferer());
        self::assertNull($this->helper->getAcceptedLanguage());
        self::assertNull($this->helper->getCurrentUrl());
        self::assertNull($this->helper->getRouteName());
    }

    /**
     * @param array<string, string> $server
     */
    private function pushRequest(string $uri = '/', array $server = []): Request
    {
        $request = Request::create(uri: $uri, server: $server);
        $this->requestStack->push($request);

        return $request;
    }
}
