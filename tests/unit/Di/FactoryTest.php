<?php
/**
 * This source file is subject to the MIT License.
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this package.
 */
declare(strict_types=1);

namespace Unit\Di;

use Headio\Phalcon\Bootstrap\Di\Factory;
use Headio\Phalcon\Bootstrap\Exception\MissingDependencyException;
use Headio\Phalcon\Bootstrap\Exception\RuntimeException;
use Phalcon\Annotations\Adapter\Memory;
use Phalcon\Annotations\Adapter\Apcu;
use Phalcon\Config\Config;
use Phalcon\Di\Di;
use Phalcon\Di\FactoryDefault;
use Phalcon\Di\FactoryDefault\Cli;
use Phalcon\Encryption\Crypt;
use Phalcon\Encryption\Security;
use Module\UnitTest;

class FactoryTest extends UnitTest
{
    protected function _after(): void
    {
        Di::reset();
    }

    public function testFactoryCanCreateDiForCliContext(): void
    {
        $result = (new Factory(new Config($this->_config())))->createDefaultCli();

        expect($result)->toBeInstanceOf(Cli::class);
    }

    public function testFactoryCanCreateDiForMvcContext(): void
    {
        $result = (new Factory(new Config($this->_config())))->createDefaultMvc();

        expect($result)->toBeInstanceOf(FactoryDefault::class);
    }

    public function testFactoryConfiguresTheContainerItIsGiven(): void
    {
        $di = new Di();

        $result = (new Factory(new Config($this->_config())))->create($di);

        expect($result)->toBe($di);
    }

    public function testFactoryCanConfigureDiContainer(): void
    {
        $result = (new Factory(new Config($this->_config())))->create(new Di());

        expect($result->get('config'))->toBeInstanceOf(Config::class);
        expect($result->get('config')->get('locale'))->toEqual('en_GB');
        expect($result->has('crypt'))->toBeTrue();
        expect($result->has('security'))->toBeTrue();
        expect($result->get('annotations'))->toBeInstanceOf(Apcu::class);

        $config = (new Config($this->_config()))->merge(new Config(['debug' => true]));
        $result = (new Factory($config))->create(new Di());

        expect($result->get('annotations'))->toBeInstanceOf(Memory::class);
    }

    public function testFactoryCreatesTheWebContainerByEitherName(): void
    {
        // createDefault() is createDefaultMvc() by a name that fits Micro too
        $result = (new Factory(new Config($this->_config())))->createDefault();

        expect($result)->toBeInstanceOf(FactoryDefault::class);
        expect($result)->notToBeInstanceOf(Cli::class);
        expect($result->getShared('config')->get('cli'))->toBeFalse();
    }

    public function testFactoryIsCliAware(): void
    {
        $factory = new Factory(new Config($this->_config()));

        expect($factory->create(new Cli())->getShared('config')->get('cli'))->toBeTrue();
        expect($factory->create(new FactoryDefault())->getShared('config')->get('cli'))->toBeFalse();
    }

    public function testFactoryRejectsAnUnknownServiceProvider(): void
    {
        $config = new Config($this->_config());
        $config->set('services', [...$config->get('services')->toArray(), 'Stub\\Provider\\DoesNotExist']);

        $this->expectException(MissingDependencyException::class);
        $this->expectExceptionMessage('Stub\\Provider\\DoesNotExist');

        (new Factory($config))->create(new Di());
    }

    public function testFactoryRejectsAServiceThatIsNoServiceProvider(): void
    {
        $config = new Config($this->_config());
        $config->set('services', [...$config->get('services')->toArray(), \stdClass::class]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('stdClass');

        (new Factory($config))->create(new Di());
    }

    /**
     * Return test config
     */
    protected function _config(): array
    {
        return [
            'annotations' => [
                'adapter' => 'Apcu',
                'options' => [
                    'lifetime' => 3600 * 24 * 30,
                    'prefix' => 'annotations',
                ],
            ],
            'debug' => false,
            'locale' => 'en_GB',
            'security' => [
                'encryption' => [
                    'padding' => Crypt::PADDING_DEFAULT,
                    'cipher' => 'aes-256-ctr',
                    'hash' => Security::CRYPT_BLOWFISH,
                    'key' => 'AQx.+ZXCV!Q3|_[%:45T$%B&+i8s7]s9~8_4L!<@[Y/_RwIP_8vS|:+.$>/$E,Tx',
                    'workFactor' => 12,
                    'useSigning' => true,
                ],
            ],
            'services' => [
                'Stub\Provider\EventManager',
                'Stub\Provider\Annotation',
                'Stub\Provider\Crypt',
                'Stub\Provider\Security',
            ],
            'timezone' => 'Europe/London',
        ];
    }
}
