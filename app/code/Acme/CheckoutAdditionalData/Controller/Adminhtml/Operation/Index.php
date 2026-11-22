<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Controller\Adminhtml\Operation;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Page;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\View\Result\PageFactory;

/**
 * Sales > Operations > Checkout Additional Data grid page.
 */
class Index extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'Acme_CheckoutAdditionalData::operations';

    /**
     * @param Context $context
     * @param PageFactory $resultPageFactory
     */
    public function __construct(
        Context $context,
        private readonly PageFactory $resultPageFactory
    ) {
        parent::__construct($context);
    }

    /**
     * @inheritDoc
     */
    public function execute(): Page
    {
        /** @var Page $page backend area page (preference of the generic result page) */
        $page = $this->resultPageFactory->create();
        $page->setActiveMenu('Acme_CheckoutAdditionalData::operations');
        $page->getConfig()->getTitle()->prepend((string)__('Checkout Additional Data Operations'));

        return $page;
    }
}
