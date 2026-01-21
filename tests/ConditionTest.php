<?php
namespace MB\Support\Conditionable\Tests;

use MB\Support\Conditionable\Actions\ActionFacade;
use MB\Support\Conditionable\Actions\ActionRegistry;
use MB\Support\Conditionable\ConditionTree;
use MB\Support\Conditionable\Contracts\ActionInterface;
use MB\Support\Conditionable\Traits\Conditionable;
use PHPUnit\Framework\TestCase;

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
        return 'implements';
    }

    public static function handle($a, $b): bool
    {
        return class_exists($a) && interface_exists($b) && is_subclass_of($a, $b);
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

class ConditionTest extends TestCase
{
    public function testBaseCondition() {
        $res =
            condition()
                ->where(fn () => time(), '>', 0)
                ->calculate()
                ->result()
        ;

        $this->assertTrue($res);
    }

    public function testLikeCondition() {
        $res = condition()
            ->whereLike('Ariel hello', 'Ariel%')
            ->whereLike('Ariel hello', '%hello')
            ->whereLike(fn () => 'Ariel hello', '%hel%')
            ->whereNotLike('Ariel hello', '%aaa%')
            ->calculate()
            ->result();

        $this->assertTrue($res);
    }

    public function testBetweenCondition() {
        $res = condition()
            ->whereBetween(10, 9, 11)
            ->whereNotBetween(20, 9, 11)
            ->calculate()
            ->result();

        $this->assertTrue($res);
    }

    public function testInCondition() {
        $res = condition()
            ->whereIn('Ariel', ['Ariel', 'John', 'Doe'])
            ->whereIn('8', [9, 11, 8])
            ->calculate()
            ->result();

        $this->assertTrue($res);
    }

    public function testExtraActionCondition() {

        ActionRegistry::register(ExtraAction::class);

        $res = condition()
            ->where(ExtraAction::class, 'implements', ActionInterface::class)
            ->calculate()
            ->result();

        $this->assertTrue($res);
    }

    public function testArrayContextCondition() {

        $array = ['age' => 10];
        $arraySecond = ['blockedLess' => 18];

        $res =
            condition()
                ->context($array, 'first')
                ->context($arraySecond, 'policy')
                ->where('first.age', '>', 'policy.blockedLess')
                ->calculate()
                ->result()
        ;

        $this->assertFalse($res);
    }

    public function testTreeCondition()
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
                ->calculate()
                ->result()
        ;

        $this->assertTrue($res);
    }

    public function testObjectContextCondition()
    {
        $res =
            condition()
                ->context(FirstTestClass::class, 'first')
                ->context(SecondTestClass::class, 'second')
                ->where('first.name',  'Ariel')
                ->whereNot('first.age', '>', 'second.age')
                ->calculate()
                ->result()
        ;

        $this->assertTrue($res);
    }

    public function testObjectContextThenCondition()
    {
        $onTrue = '';

        $res =
            condition()
                ->context(FirstTestClass::class, 'first')
                ->where('first.name',  'Ariel')
                ->where('first.age', '<', 18)
                ->calculate()
                ->then(
                    onTrue: function() use (&$onTrue) { $onTrue = 'setLogger'; },
                )
                ->result()
        ;

        $this->assertTrue($res);
        $this->assertEquals('setLogger', $onTrue);

    }

    public function testTraitBasicCondition()
    {
        $entity = new TestEntity();

        $result = $entity->condition()
            ->where('this.name', 'John')
            ->where('this.age', '>', 18)
            ->calculate()
            ->result();

        $this->assertTrue($result);
    }

    public function testTraitWithProtectedProperty()
    {
        $entity = new TestEntity();

        $result = $entity->condition()
            ->where('this.email', 'john@example.com')
            ->calculate()
            ->result();

        $this->assertTrue($result);
    }

    public function testTraitWithPrivateProperty()
    {
        $entity = new TestEntity();

        $result = $entity->condition()
            ->where('this.isActive', true)
            ->calculate()
            ->result();

        $this->assertFalse($result);
    }

    public function testTraitWithGetter()
    {
        $entity = new TestEntity();

        $result = $entity->condition()
            ->where('this.email', 'like', '%@example.com')
            ->calculate()
            ->result();

        $this->assertTrue($result);
    }

    public function testTraitWithIsMethod()
    {
        $entity = new TestEntity();

        $result = $entity->condition()
            ->where('this.verified', true)
            ->calculate()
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
                    ->logic('and')
                    ->where('this.name', 'John')
                    ->where('this.age', '>=', 18)
            )
            ->calculate()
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
            ->calculate()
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
            ->calculate()
            ->result();

        $this->assertTrue($result);
    }

    public function testTraitWithInCondition()
    {
        $product = new TestProduct();

        $result = $product->condition()
            ->whereIn('this.category', ['electronics', 'books', 'clothing'])
            ->calculate()
            ->result();

        $this->assertTrue($result);
    }

    public function testTraitWithBetweenCondition()
    {
        $product = new TestProduct();

        $result = $product->condition()
            ->whereBetween('this.price', 100, 200)
            ->calculate()
            ->result();

        $this->assertTrue($result);
    }

    public function testTraitNegativeCondition()
    {
        $entity = new TestEntity();

        $result = $entity->condition()
            ->whereNot('this.name', 'Jane')
            ->negative()
            ->calculate()
            ->result();

        $this->assertFalse($result);
    }

    public function testTraitOrLogic()
    {
        $entity = new TestEntity();

        $result = $entity->condition()
            ->logic('or')
            ->where('this.name', 'Jane')
            ->where('this.age', 25)
            ->calculate()
            ->result();

        $this->assertTrue($result);
    }
}
