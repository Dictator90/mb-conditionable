<?php
namespace MB\Support\Conditionable\Tests;

use MB\Support\Conditionable\Actions\ActionFacade;
use MB\Support\Conditionable\Actions\ActionRegistry;
use MB\Support\Conditionable\Context\Registry;
use MB\Support\Conditionable\Contracts\ActionInterface;
use MB\Support\Conditionable\Traits\Conditionable;
use PHPUnit\Framework\TestCase;

class ConditionTest extends TestCase
{
    public function test_base_time_with_fn() {
        $res = condition()
            ->where(fn () => time(), '>', 0)
            ->result();

        $this->assertTrue($res);
    }

    public function test_like() {
        $res = condition()
            ->whereLike('Ariel hello', 'Ariel%')
            ->whereLike('Ariel hello', '%hello')
            ->whereLike(fn () => 'Ariel hello', '%hel%')
            ->whereNotLike('Ariel hello', '%aaa%')
            ->result();

        $this->assertTrue($res);
    }

    public function test_between() {
        $res = condition()
            ->whereBetween(10, 9, 11)
            ->whereNotBetween(20, 9, 11)
            ->result();

        $this->assertTrue($res);
    }

    public function test_in() {
        $res = condition()
            ->whereIn('Ariel', ['Ariel', 'John', 'Doe'])
            ->whereIn('8', [9, 11, 8])
            ->result();

        $this->assertTrue($res);
    }

    public function test_extra_action() {

        ActionRegistry::register(ExtraAction::class);

        $res = condition()
            ->where('4', 'custom', '2')
            ->result();

        $this->assertTrue($res);
    }

    public function test_array_context() {

        $array = ['age' => 10];
        $arraySecond = ['blockedLess' => 18];

        $res =
            condition()
                ->context($array, 'first')
                ->context($arraySecond, 'policy')
                ->where('first.age', '>', 'policy.blockedLess')
                ->result()
        ;

        $this->assertFalse($res);
    }

    public function test_tree()
    {
        $target1 = fn() => 20;
        $class = new class
        {
            protected $age = 18;

            public function getAge()
            {
                return $this->age;
            }

            public function getName()
            {
                return 'test-name';
            }
        };

        $res =
            condition()
                ->context($class, 'class')
                ->whereIn($target1, [10, 20, 30])
                ->where('class.age', 18)
                ->whereLike('class.name', 'test%')
                ->result()
        ;

        $this->assertTrue($res);
    }

    public function test_object_context()
    {
        $res =
            condition()
                ->context(FirstTestClass::class, 'first')
                ->context(SecondTestClass::class, 'second')
                ->where('first.name',  'Ariel')
                ->notGroup(fn ($cond) => $cond->where('first.age', '>', 'second.age'))
                ->result()
        ;

        $this->assertTrue($res);
    }

    public function test_object_context_then()
    {
        $testClass = new FirstTestClass();
        $res =
            condition()
                ->context($testClass, 'first')
                ->where('first.name',  'Ariel')
                ->where('first.age', '<', 18)
                ->calculate()
                ->then(
                    fn (bool $isTrue, Registry $context) => $isTrue && $context->get('first')->name = 'Snow'
                )
                ->result()
        ;

        $this->assertTrue($res);
        $this->assertEquals('Snow', $testClass->name);

    }

    public function testTraitBasicCondition()
    {
        $entity = new TestEntity();

        $result = $entity->condition()
            ->where('this.name', 'John')
            ->where('this.age', '>', 18)
            ->result();

        $this->assertTrue($result);
    }

    public function testTraitWithProtectedProperty()
    {
        $entity = new TestEntity();

        $result = $entity->condition()
            ->where('this.email', 'john@example.com')
            ->result();

        $this->assertTrue($result);
    }

    public function testTraitWithPrivateProperty()
    {
        $entity = new TestEntity();

        $result = $entity->condition()
            ->where('this.isActive', true)
            ->result();

        $this->assertFalse($result);
    }

    public function testTraitWithGetter()
    {
        $entity = new TestEntity();

        $result = $entity->condition()
            ->where('this.email', 'like', '%@example.com')
            ->result();

        $this->assertTrue($result);
    }

    public function testTraitWithIsMethod()
    {
        $entity = new TestEntity();

        $result = $entity->condition()
            ->where('this.verified', true)
            ->result();

        $this->assertTrue($result);
    }

    public function testTraitProxyMethods()
    {
        $entity = new TestEntity();

        $result = $entity
            ->condition()
            ->where(
                $entity
                    ->condition()
                    ->logicAnd()
                    ->where('this.name', 'John')
                    ->where('this.age', '>=', 18)
            )
            ->result();

        $this->assertTrue($result);
    }

    public function testTraitCheckMethod()
    {
        $entity = new TestEntity();

        $result = $entity->check(['this.name', 'John']);

        $this->assertTrue($result);
    }

    public function testTraitCheckWithMultipleConditions()
    {
        $entity = new TestEntity();

        $result = $entity->check(['this.name', 'John'], ['this.age', '>', 18]);

        $this->assertTrue($result);
    }

    public function testTraitFreshCondition()
    {
        $entity = new TestEntity();

        $result = $entity->condition(true)
            ->where('this.age', 25)
            ->result();

        $this->assertTrue($result);
    }

    public function testTraitNestedConditions()
    {
        $product = new TestProduct();

        $inner = $product->condition()->where('this.category', 'electronics');
        $result = $product->condition()
            ->where('this.price', '>', 100)
            ->where($inner)
            ->result();

        $this->assertTrue($result);
    }

    public function testTraitWithInCondition()
    {
        $product = new TestProduct();

        $result = $product->condition()
            ->whereIn('this.category', ['electronics', 'books', 'clothing'])
            ->result();

        $this->assertTrue($result);
    }

    public function testTraitWithBetweenCondition()
    {
        $product = new TestProduct();

        $result = $product->condition()
            ->whereBetween('this.price', 100, 200)
            ->result();

        $this->assertTrue($result);
    }

    public function testTraitNegativeCondition()
    {
        $entity = new TestEntity();

        $result = $entity->condition()
            ->notGroup(fn ($cond) => $cond->where('this.name', 'Jane'))
            ->negative()
            ->result();

        $this->assertFalse($result);
    }

    public function testTraitOrLogic()
    {
        $entity = new TestEntity();

        $result = $entity->condition()
            ->logicOr()
            ->where('this.name', 'Jane')
            ->where('this.age', 25)
            ->result();

        $this->assertTrue($result);
    }
}

class FirstTestClass
{
    public $name = 'Ariel';
    protected $age = 17;

    public function getCity()
    {
        return "new york";
    }

    public function getAge()
    {
        return $this->age;
    }

    protected function getColor()
    {
        return "white";
    }
}

class SecondTestClass
{
    public $name = 'Fake Ariel';
    protected $age = 25;

    public function getCity()
    {
        return "new york";
    }

    public function getAge()
    {
        return $this->age;
    }

    protected function getColor()
    {
        return "black";
    }
}

class ExtraAction implements ActionInterface
{

    public static function operator(): string|array
    {
        return 'custom';
    }

    public static function handle($a, $b): bool
    {
        return ((int) $a / (int) $b) > 1;
    }
}

// Trait test classes

class TestEntity
{
    use Conditionable;

    public string $name = 'John';
    public int $age = 25;
    protected string $email = 'john@example.com';
    private bool $isActive = true;

    public function getEmail(): string
    {
        return $this->email;
    }

    public function isVerified(): bool
    {
        return true;
    }
}

class TestProduct
{
    use Conditionable;

    public float $price = 150.0;
    public string $category = 'electronics';
    public ?string $discount = null;
}
