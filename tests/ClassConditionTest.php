<?php
namespace MB\Support\Conditionable\Tests;

use PHPUnit\Framework\TestCase;

class ClassConditionTest extends TestCase
{
    public function test_string_class_implement_interface() {
        $res =
            condition()
                ->whereImplement(ChildClass::class, ClassInterface::class)
                ->calculate()
                ->result()
        ;

        $this->assertTrue($res);
    }

    public function test_object_instanceof_class() {
        $res =
            condition()
                ->whereInstanceof(new ChildClass(), ParentClass::class)
                ->calculate()
                ->result()
        ;

        $this->assertTrue($res);
    }

    public function test_object_not_instanceof_class() {
        $res =
            condition()
                ->whereInstanceof(new OtherChildClass(), ParentClass::class)
                ->calculate()
                ->result()
        ;

        $this->assertFalse($res);
    }

    public function test_parent_class_extends_interface() {
        $res =
            condition()
                ->whereExtends(ParentClass::class, ClassInterface::class)
                ->calculate()
                ->result()
        ;

        $this->assertTrue($res);
    }

    public function test_parent_class_use_trait() {
        $res =
            condition()
                ->whereUsesTrait(ParentClass::class, ClassTrait::class)
                ->calculate()
                ->result()
        ;

        $this->assertTrue($res);
    }

    public function test_child_class_use_trait() {
        $res =
            condition()
                ->whereUsesTrait(ChildClass::class, ClassTrait::class)
                ->calculate()
                ->result()
        ;

        $this->assertTrue($res);
    }

    public function test_child_class_has_public_property() {
        $res =
            condition()
                ->whereHasProperty(ChildClass::class, 'property')
                ->calculate()
                ->result()
        ;

        $this->assertTrue($res);
    }

    public function test_other_child_class_has_private_property() {
        $res =
            condition()
                ->whereHasProperty(OtherChildClass::class, 'property')
                ->calculate()
                ->result()
        ;

        $this->assertTrue($res);
    }

    public function test_child_class_has_public_method() {
        $res =
            condition()
                ->whereHasMethod(ChildClass::class, 'publicMethod')
                ->calculate()
                ->result()
        ;

        $this->assertTrue($res);
    }
    public function test_context_child_class_has_property_and_public_property_implement_interface() {
        $res =
            condition()
                ->context(ChildClass::class, 'child')
                ->whereHasPublicProperty('child', 'class')
                ->whereImplement('child.class', OtherClassInterface::class)
                ->calculate()
                ->result()
        ;

        $this->assertTrue($res);
    }

    public function test_context_other_child_class_has_property_and_private_property_implement_interface() {
        $res =
            condition()
                ->context(OtherChildClass::class, 'other_child')
                ->whereHasProperty('other_child', 'class')
                ->whereImplement('other_child.class', ClassInterface::class)
                ->calculate()
                ->result()
        ;

        $this->assertFalse($res);
    }

    public function test_context_other_child_class_has_property_and_private_property_implement_interface_without_alias() {
        $res =
            condition()
                ->context(OtherChildClass::class, 'other_child')
                ->whereHasProperty(OtherChildClass::class, 'class')
                ->whereImplement(OtherChildClass::class . '.class', ClassInterface::class)
                ->calculate()
                ->result()
        ;

        $this->assertFalse($res);
    }
}

interface ClassInterface {}
interface OtherClassInterface {}
trait ClassTrait {}
class ParentClass implements ClassInterface {
    use ClassTrait;
}
class OtherParentClass implements OtherClassInterface{}
class ChildClass extends ParentClass {
    public $property;
    public $class;

    public function __construct()
    {
        $this->class = new OtherChildClass();
    }

    public static function publicStaticMethod() {}
    public function publicMethod() {}
}
class OtherChildClass extends OtherParentClass{
    private $property;
    private $class;

    public function __construct()
    {
        $this->class = new ParentClass();
    }

    public static function privateStaticMethod() {}
    private function privateMethod() {}
}
