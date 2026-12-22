<?php
/**
 * Copyright © Alekseon sp. z o.o.
 * http://www.alekseon.com/
 */
declare(strict_types=1);

namespace Alekseon\CustomFormsBuilder\Test\Unit\Model;

use Alekseon\CustomFormsBuilder\Model\FormRepository;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Class FormRepositoryTest
 * @package Alekseon\CustomFormsBuilder\Test\Unit\Model
 */
class FormRepositoryTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @var MockObject|\Alekseon\CustomFormsBuilder\Model\Form
     */
    protected $form;

    /**
     * @var MockObject|\Alekseon\CustomFormsBuilder\Model\ResourceModel\Form
     */
    protected $formResource;

    /**
     * @var MockObject|\Alekseon\CustomFormsBuilder\Model\FormRepository
     */
    protected $formRepository;

    /**
     * Initialize repository
     */
    protected function setUp(): void
    {
        $formFactory = $this->getMockBuilder(\Alekseon\CustomFormsBuilder\Model\FormFactory::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['create'])
            ->getMock();
        $this->formResource = $this->getMockBuilder(\Alekseon\CustomFormsBuilder\Model\ResourceModel\Form::class)
            ->disableOriginalConstructor()
            ->getMock();
        $this->form = $this->getMockBuilder(\Alekseon\CustomFormsBuilder\Model\Form::class)->disableOriginalConstructor()->getMock();

        $formFactory->expects($this->any())
            ->method('create')
            ->willReturn($this->form);

        $this->formRepository = new FormRepository(
            $formFactory
        );
    }

    /**
     * @test
     */
    public function testGetByIdException()
    {
        $this->expectException('Magento\Framework\Exception\NoSuchEntityException');
        $formId = '123';

        $this->form->expects($this->once())
            ->method('getId')
            ->willReturn(false);
        $this->formResource->expects($this->once())
            ->method('load')
            ->with($this->form, $formId)
            ->willReturn($this->form);
        $this->form->expects($this->once())
            ->method('getResource')
            ->willReturn($this->formResource);
        $this->formRepository->getById($formId);
    }

    /**
     * @test
     */
    public function testGetByIdWithNullIdReturnsEmptyFormWithoutLoading()
    {
        $this->form->method('getId')->willReturn(null);
        $this->form->expects($this->never())->method('getResource');

        $this->assertSame($this->form, $this->formRepository->getById(null, null, true));
    }

    /**
     * @test
     */
    public function testGetByIdWithNullIdException()
    {
        $this->form->method('getId')->willReturn(null);
        $this->form->expects($this->never())->method('getResource');

        $this->expectException(\Magento\Framework\Exception\NoSuchEntityException::class);
        $this->formRepository->getById(null);
    }

    /**
     * Form has to be loaded once per store, also when identifier is already known from another store
     *
     * @test
     */
    public function testGetByIdentifierIsCachedPerStore()
    {
        $this->form->method('getId')->willReturn(5);
        $this->form->method('getResource')->willReturn($this->formResource);
        $this->form->method('__call')->willReturnCallback(
            fn ($method) => $method === 'getIdentifier' ? 'contact' : null
        );
        $this->formResource->expects($this->exactly(2))
            ->method('load')
            ->with($this->form, 'contact', 'identifier');

        foreach ([1, 2, 1, 2] as $storeId) {
            $this->assertSame($this->form, $this->formRepository->getByIdentifier('contact', $storeId));
        }
    }
}
