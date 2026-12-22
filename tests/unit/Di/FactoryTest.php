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
use Headio\Phalcon\Bootstrap\Di\FactoryInterface;
use Phalcon\Annotations\Adapter\Memory;
use Phalcon\Annotations\Adapter\Apcu;
use Phalcon\Config\Config;
use Phalcon\Di\Di;
use Phalcon\Di\DiInterface;
use Phalcon\Di\FactoryDefault;
use Phalcon\Di\FactoryDefault\Cli;
use Phalcon\Encryption\Crypt;
use Phalcon\Encryption\Security;
use Mockery;
use Module\UnitTest;

class FactoryTest extends UnitTest
{
    private $mock;

    protected function _before()
    {
        $config = new Config($this->_config());
        $this->mock = Mockery::mock(
            Factory::class,
            FactoryInterface::class,
            [$config]
        )
        ->makePartial();

        $this->mock->allows()->createDefaultMvc()->andReturn(new FactoryDefault());
        $this->mock->allows()->createDefaultCli()->andReturn(new Cli());
        $this->mock->allows()->create()->with(new Di())->andReturn(new Di());
    }

    public function testFactoryCanCreateDiForCliContext(): void
    {
        expect($this->mock->createDefaultCli())->toBeInstanceOf(Cli::class);
    }

    public function testFactoryCanCreateDiForMvcContext(): void
    {
        expect($this->mock->createDefaultMvc())->toBeInstanceOf(FactoryDefault::class);
    }

    public function testFactoryCanCreateDiForNamedContext(): void
    {
        expect($this->mock->create(new Di()))->toBeInstanceOf(DiInterface::class);
    }

    public function testFactoryCanConfigureDiContainer(): void
    {
        $result = $this->mock->create(new Di());

        expect($result->get('config'))->toBeInstanceOf(Config::class);

        $config = $result->get('config');
        expect($config->get('locale'))->toEqual('en_GB');

        expect($result->has('crypt'))->toEqual(true);

        expect($result->has('security'))->toEqual(true);

        expect($result->get('annotations'))->toBeInstanceOf(Apcu::class);

        $config = (new Config($this->_config()))
            ->merge(
                new Config(
                    [
                        'debug' => true,
                    ]
                )
            );
        $mock = Mockery::mock(Factory::class, [$config])->makePartial();
        $result = $mock->create(new Di());

        expect($result->get('annotations'))->toBeInstanceOf(Memory::class);
    }

    public function testFactoryIsCliAware(): void
    {
        $result = $this->mock->create(new Cli())->getConfig()['cli'];

        expect($result)->toBeTrue();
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
