<?php

declare(strict_types=1);

namespace Histats\Http;

use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverExpectedCondition;
use Facebook\WebDriver\WebDriverWait;
use Facebook\WebDriver\Exception\NoSuchElementException;
use Histats\Config;
use Histats\Exception\NetworkException;
use Histats\Exception\TimeoutException;

/**
 * Browser-based HTTP client using php-webdriver (Chrome).
 * Required because Histats.com uses JavaScript to dynamically load data.
 */
class BrowserClient
{
    private ?RemoteWebDriver $driver = null;
    private bool $isLoggedIn = false;
    private string $chromeDriverPath;
    private ?int $chromeDriverPid = null;

    public function __construct(private Config $config)
    {
        // Find chromedriver
        $this->chromeDriverPath = $this->findChromeDriver();
    }

    private function findChromeDriver(): string
    {
        $paths = [
            __DIR__ . '/../../drivers/chromedriver',
            '/usr/local/bin/chromedriver',
            '/usr/bin/chromedriver',
            'chromedriver',
        ];

        foreach ($paths as $path) {
            if (file_exists($path) && is_executable($path)) {
                return $path;
            }
        }

        return 'chromedriver'; // Hope it's in PATH
    }

    /**
     * Start ChromeDriver and create WebDriver instance.
     */
    private function getDriver(): RemoteWebDriver
    {
        if ($this->driver === null) {
            // Start ChromeDriver
            $this->startChromeDriver();

            // Configure Chrome options
            $options = new ChromeOptions();
            $options->addArguments([
                '--headless',
                '--disable-gpu',
                '--no-sandbox',
                '--disable-dev-shm-usage',
                '--window-size=1920,1080',
                '--disable-blink-features=AutomationControlled',
                '--user-agent=Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            ]);

            $capabilities = DesiredCapabilities::chrome();
            $capabilities->setCapability(ChromeOptions::CAPABILITY, $options);

            // Connect to ChromeDriver
            $this->driver = RemoteWebDriver::create(
                'http://localhost:9515',
                $capabilities,
                $this->config->timeout * 1000,
                $this->config->timeout * 1000
            );
        }

        return $this->driver;
    }

    private function startChromeDriver(): void
    {
        // Check if already running
        $socket = @fsockopen('localhost', 9515, $errno, $errstr, 1);
        if ($socket) {
            fclose($socket);
            return; // Already running
        }

        // Start ChromeDriver
        $command = sprintf('%s --port=9515 > /dev/null 2>&1 & echo $!', escapeshellarg($this->chromeDriverPath));
        $pid = trim(shell_exec($command) ?? '');
        
        if (!empty($pid)) {
            $this->chromeDriverPid = (int) $pid;
        }

        // Wait for ChromeDriver to start
        $maxWait = 10;
        for ($i = 0; $i < $maxWait; $i++) {
            $socket = @fsockopen('localhost', 9515, $errno, $errstr, 1);
            if ($socket) {
                fclose($socket);
                return;
            }
            sleep(1);
        }

        throw new NetworkException('Failed to start ChromeDriver');
    }

    /**
     * Navigate to URL and wait for JavaScript to execute.
     */
    public function get(string $url, int $waitMs = 2000): string
    {
        try {
            $driver = $this->getDriver();
            $driver->get($url);
            
            // Wait for JavaScript to execute
            usleep($waitMs * 1000);
            
            // Get the fully rendered HTML
            return $driver->getPageSource();
        } catch (\Exception $e) {
            if (str_contains($e->getMessage(), 'timeout') || str_contains($e->getMessage(), 'Timeout')) {
                throw new TimeoutException('Browser request timed out: ' . $e->getMessage(), 0, $e);
            }
            throw new NetworkException('Browser error: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Login to Histats.
     */
    public function login(string $email, string $password): bool
    {
        try {
            $driver = $this->getDriver();
            
            // Go to login page
            $driver->get('https://www.histats.com/viewstats/');
            sleep(2);
            
            // Fill email field (field name is 'user' on the main page)
            try {
                $emailField = $driver->findElement(WebDriverBy::name('user'));
                $emailField->clear();
                $emailField->sendKeys($email);
            } catch (NoSuchElementException $e) {
                throw new NetworkException('Email field not found');
            }
            
            // Fill password field (field name is 'pass' on the main page)
            try {
                $passwordField = $driver->findElement(WebDriverBy::name('pass'));
                $passwordField->clear();
                $passwordField->sendKeys($password);
            } catch (NoSuchElementException $e) {
                throw new NetworkException('Password field not found');
            }
            
            // Click login button
            try {
                $submitButton = $driver->findElement(WebDriverBy::name('B1'));
                $submitButton->click();
            } catch (NoSuchElementException $e) {
                throw new NetworkException('Login button not found');
            }
            
            // Wait for login to complete
            sleep(3);
            
            // Check if logged in
            $html = $driver->getPageSource();
            $this->isLoggedIn = str_contains($html, 'DOLOGOUT') && !str_contains($html, 'please LOGIN');
            
            return $this->isLoggedIn;
        } catch (NetworkException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new NetworkException('Login error: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Check if currently logged in.
     */
    public function isLoggedIn(): bool
    {
        return $this->isLoggedIn;
    }

    /**
     * Get current page HTML.
     */
    public function getHtml(): string
    {
        return $this->getDriver()->getPageSource();
    }

    /**
     * Close the browser.
     */
    public function close(): void
    {
        if ($this->driver !== null) {
            try {
                $this->driver->quit();
            } catch (\Exception $e) {
                // Ignore
            }
            $this->driver = null;
        }
        
        // Stop ChromeDriver if we started it
        if ($this->chromeDriverPid !== null) {
            posix_kill($this->chromeDriverPid, SIGTERM);
            $this->chromeDriverPid = null;
        }
        
        $this->isLoggedIn = false;
    }

    public function __destruct()
    {
        $this->close();
    }
}
