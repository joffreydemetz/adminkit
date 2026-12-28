<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\AdminKit\List;

use JDZ\Form\Contract\FormInterface;
use JDZ\Form\Field\Search;
use JDZ\Form\Field\Select;
use JDZ\Form\Filter\IntFilter;
use JDZ\Form\FormButton;
use JDZ\Form\FormRow;
use JDZ\Form\FormRow\Hidden as HiddenRow;
use JDZ\Form\Field\Hidden as HiddenField;
use JDZ\Form\FormRow\Inputgroup;
use JDZ\Form\SelectFieldOption;

/**
 * Builds the standard admin filterbar structure on a form: hidden
 * component/listUrl carriers, a `searchbox` fieldset (code select + search
 * input + submit/reset buttons), a `sorting` fieldset (limit + orderBy
 * selects) and an empty `filters` fieldset for per-component filters.
 *
 * Labels go through an injected translator (`fn(string $key): string`), so
 * the scaffold carries no i18n, HTTP or framework coupling. The consumer
 * keeps the returned orderBy/code selects to append component-specific
 * options.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
final class FilterFormScaffold
{
    private Select $orderByField;
    private Select $codeField;

    /** @param \Closure(string):string $translate */
    public function __construct(
        private FormInterface $form,
        private string $prefix,
        private \Closure $translate,
    ) {}

    /**
     * Build the filterbar structure. Mirrors the legacy admin filter form
     * layout exactly (row order matters for rendered output).
     *
     * Call it once, before the other methods. The orderBy select starts with an
     * empty option then `a.id` ascending / descending; the code select with an
     * empty option then `ID`; the limit select offers 10, 20, 50 and 100.
     */
    public function build(): static
    {
        // once: a second run made new selects the form never received
        if (isset($this->orderByField)) {
            return $this;
        }

        $this->form->addFormRow(
            (new HiddenRow('component'))
            ->setField(new HiddenField('component')),
        );

        $this->form->addFormRow(
            (new HiddenRow('listUrl'))
            ->setField(new HiddenField('listUrl')),
        );

        $searchboxFieldset = $this->form->makeFormFieldset('searchbox');
        $sortingFieldset = $this->form->makeFormFieldset('sorting');
        $this->form->makeFormFieldset('filters');

        $this->orderByField = (new Select('orderBy'))
            ->setOptions([new SelectFieldOption('', ' - ')]);

        $this->codeField = (new Select('code'))
            ->setOptions([new SelectFieldOption('', ' - ')]);

        $sortingFieldset->addFormRow(
            (new FormRow('limit'))
            ->withLabel(false)
            ->setPrefix($this->prefix)
            ->setField(
                (new Select('limit'))
                ->addFilter(new IntFilter())
                ->setOptions([
                    new SelectFieldOption('10', '10'),
                    new SelectFieldOption('20', '20'),
                    new SelectFieldOption('50', '50'),
                    new SelectFieldOption('100', '100'),
                ]),
            ),
        );

        $sortingFieldset->addFormRow(
            (new FormRow('orderBy'))
            ->withLabel(false)
            ->setPrefix($this->prefix)
            ->setField($this->orderByField),
        );

        $searchInput = (new Inputgroup('search'))
            ->withLabel(false)
            ->setPrefix($this->prefix)
            ->addPart($this->codeField, 'code')
            ->addPart(new Search('search'), 'search')
            ->addPart(
                (new FormButton('submit'))
                ->setTag('button')
                ->setIcon('halflings halflings-search')
                ->addStyle('btn-success')
                ->addDataAttr('submit', 'true'),
                'ok',
            )
            ->addPart(
                (new FormButton('reset'))
                ->setTag('button')
                ->setIcon('halflings halflings-remove')
                ->addStyle('btn-danger')
                ->addDataAttr('reset', 'true'),
                'reset',
            );

        $searchboxFieldset->addFormRow($searchInput);

        $this->orderByField
            ->addOption(new SelectFieldOption('a.id ASC', 'ID ' . ($this->translate)('ORDER_ASC')))
            ->addOption(new SelectFieldOption('a.id DESC', 'ID ' . ($this->translate)('ORDER_DESC')));

        $this->codeField
            ->addOption(new SelectFieldOption('ID', ($this->translate)('ID')));

        return $this;
    }

    /**
     * The orderBy select, to append component-specific ordering options.
     *
     * @throws \LogicException before build()
     */
    public function getOrderByField(): Select
    {
        $this->assertBuilt(__FUNCTION__);
        return $this->orderByField;
    }

    /**
     * The search code select, to append component-specific search codes.
     *
     * @throws \LogicException before build()
     */
    public function getCodeField(): Select
    {
        $this->assertBuilt(__FUNCTION__);
        return $this->codeField;
    }

    /**
     * Title ASC/DESC ordering options + TITLE search code.
     *
     * @throws \LogicException before build()
     */
    public function addTitleSortOptions(): static
    {
        $this->assertBuilt(__FUNCTION__);
        $this->orderByField
            ->addOption(new SelectFieldOption('a.title ASC', ($this->translate)('TITLE') . ' ' . ($this->translate)('ORDER_ASC')))
            ->addOption(new SelectFieldOption('a.title DESC', ($this->translate)('TITLE') . ' ' . ($this->translate)('ORDER_DESC')));

        $this->codeField
            ->addOption(new SelectFieldOption('TITLE', ($this->translate)('TITLE')));

        return $this;
    }

    /**
     * Yes/no published select in the `filters` fieldset.
     *
     * Its values are '' (any), 'Y' and 'N'; the consumer maps them to the 1 / 0
     * that AdminQuery::filterPublished() takes.
     *
     * @throws \LogicException before build()
     */
    public function addPublishedFilter(): static
    {
        $this->assertBuilt(__FUNCTION__);
        $this->form->getFieldset('filters')->addFormRow(
            (new FormRow('published'))
            ->withLabel(false)
            ->setPrefix($this->prefix)
            ->setField(
                (new Select('published'))
                ->setOptions([
                    new SelectFieldOption('', ($this->translate)('PUBLISHED')),
                    new SelectFieldOption('Y', ($this->translate)('YES')),
                    new SelectFieldOption('N', ($this->translate)('NO')),
                ]),
            ),
        );

        return $this;
    }

    /**
     * @throws \LogicException when build() has not run: the selects and the fieldsets do not exist yet
     */
    private function assertBuilt(string $method): void
    {
        if (!isset($this->orderByField)) {
            throw new \LogicException('FilterFormScaffold::build() must be called before ' . $method . '()');
        }
    }
}
