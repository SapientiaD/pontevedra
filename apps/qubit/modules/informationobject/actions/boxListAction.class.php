<?php

/*
 * This file is part of the Access to Memory (AtoM) software.
 *
 * Access to Memory (AtoM) is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Access to Memory (AtoM) is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Access to Memory (AtoM).  If not, see <http://www.gnu.org/licenses/>.
 */

/**
 * Box list report
 *
 * @package    AccesstoMemory
 * @subpackage informationobject
 * @author     Edgar Rodríguez <edgar.rodriguez@xercode.es>
 */
class InformationObjectBoxListAction extends sfAction
{
  // Arrays not allowed in class constants
  public static
    $NAMES = array(
      'sortBy',
      'dateStart',
      'dateEnd',
      'publicationStatus'
    );

  const MAX_BOX_COUNT = 20000;

  protected function dateWidget()
  {
    $widget = new sfWidgetFormInput;
    $widget->setAttribute('data-attach-datepicker', 'true');
    return $widget;
  }

  protected function addField($name)
  {
    switch ($name)
    {
      case 'publicationStatus':
        $this->form->setValidator('publicationStatus', new sfValidatorString);

        $choices = array();
        $choices[null] = null;
        foreach (QubitTaxonomy::getTaxonomyTerms(QubitTaxonomy::PUBLICATION_STATUS_ID) as $item)
        {
            $choices[$item->id] = $item->__toString();
        }

        $this->form->setValidator('publicationStatus', new sfValidatorString);
        $this->form->setWidget('publicationStatus', new sfWidgetFormSelect(array('choices' => $choices)));

      break;

      case 'dateStart':
      case 'dateEnd':
        $this->form->setValidator($name, new sfValidatorString);
        $this->form->setWidget($name, $this->dateWidget());
        $this->form->setValidator($name, new sfValidatorDate(array(
          'date_format' => '/^(?P<year>\d{4})-(?P<month>\d{2})-(?P<day>\d{2})$/',
          'date_format_error' => 'YYYY-MM-DD')));
        if (strpos($name, 'Start') !== false)
        {
          $this->form->getWidgetSchema()->{$name}->setLabel($this->context->i18n->__('Start'));
        }
        else
        {
          $this->form->getWidgetSchema()->{$name}->setLabel($this->context->i18n->__('End'));
        }

        break;

      case 'sortBy':
        $choices = array(
          'boxes.asc' => $this->context->i18n->__('Boxes (ascending)'),
          'boxes.desc' => $this->context->i18n->__('Boxes (descending)'),
          'createdAt.asc' => $this->context->i18n->__('Oldest created'),
          'createdAt.desc' => $this->context->i18n->__('Most recently created'),
          'dates.startDate.asc' => $this->context->i18n->__('Oldest start date'),
          'dates.endDate.asc' => $this->context->i18n->__('Oldest end date'),
          'dates.startDate.desc' => $this->context->i18n->__('Most recent start date'),
          'dates.endDate.desc' => $this->context->i18n->__('Most recent end date'),
        );

        $this->form->setDefault($name, 'boxes.asc');
        $this->form->setValidator($name, new sfValidatorChoice(array('choices' => array_keys($choices))));
        $this->form->setWidget($name, new sfWidgetFormChoice(array(
          'expanded' => true,
          'choices' => $choices)));

        break;
    }
  }

  public function validateMaxBoxCount($validator, $values)
  {
    if ($this->boxCount > self::MAX_BOX_COUNT)
    {
      $this->logMessage('Demasiados resultados (' . $this->boxCount . ') realizando un informe boxList', 'warning');
    }

    return $values;
  }

  public function execute($request)
  {
    $this->resource = $this->getRoute()->resource;
    if (!isset($this->resource))
    {
      $this->forward404();
    }

    $culture = $culture = $this->context->user->getCulture();
    $this->form = new sfForm;
    $this->form->getValidatorSchema()->setOption('allow_extra_fields', true);
    $this->form->getValidatorSchema()->setPostValidator(
      new sfValidatorCallback(array('callback' => array($this, 'validateMaxBoxCount'))));

    foreach ($this::$NAMES as $name)
    {
      $this->addField($name);
    }

    if ($request->isMethod('post'))
    {
      $this->form->bind($request->getPostParameters());
      if ($this->form->isValid())
      {
        $this->listOfBoxes = $this->getListOfBoxes($this->resource->id);
        if ($this->listOfBoxes)
        {
          $this->repository = QubitRepository::getById($this->resource->repositoryId);
          $this->repoAddress= QubitInformationObject::getPrimaryContactByPDO($this->repository->id);

          return sfView::SUCCESS;
        }
        else
        {
          $this->form->bind($request->getPostParameters());
          $this->noResultsSuccess = true;
        }
      }
    }

    return 'Criteria';
  }

  private function getListOfBoxes($id)
  {
    /*
     * Sort init
     */
    $sort = $this->form->getValue('sortBy');
    if (empty($sort) || strpos($sort, '.') === false)
    {
      $sort = 'boxes.asc';
    }

    $sortSplit = explode('.', $sort);
    $sortDirection = $sortSplit[count($sortSplit) - 1];
    $sortField = str_replace('.'.$sortDirection, '', implode('.', $sortSplit));

    // Filter invalid input
    if (!in_array($sortDirection, ['asc', 'desc']) || !in_array($sortField, ['boxes', 'createdAt', 'dates.startDate', 'dates.endDate']))
    {
      $sortDirection = 'asc';
      $sortField = 'boxes';
    }

    /*
     * Get this informationObject's lft, rgt and repository_id, to search inside it
     */
    $sql = "SELECT lft, rgt, repository_id FROM information_object WHERE id = ?";
    $thisIoData = QubitPdo::fetchOne($sql, array($id));

    /*
     * Query
     */
    $sqlSelects = [
        // Identifier format:
        // 128/1/2 = box 128, exp 1/2
        // This takes whatever is before the first "/" (the box), and strips any dot (1.256 to 1256)
        "replace(substring_index(`identifier`,'/',1), '.', '') AS box",
        // This replaces the box (before dot stripping) and the first "/", to get the exp
        "replace(`identifier`, concat(substring_index(`identifier`,'/',1), '/'), '') AS exp",
        "replace(`identifier`, concat(substring_index(`identifier`,'/',2), '/'), '') AS subexp",
        "institution_responsible_identifier AS depo",
        "title"
    ];
    $sqlTables = [
        '`information_object` io',
        '`information_object_i18n` i18n'
    ];
    $sqlJoins = [];
    $sqlWheres = [
        'AND (level_of_description_id = :simpleUnitIo OR level_of_description_id = :compoundUnitIo)',
        'AND repository_id = :repositoryId',
        'AND lft > :lft',
        'AND rgt < :rgt',
        'AND io.id = i18n.id',
        "AND `identifier` LIKE '%/%'"
    ];
    $sqlSortField = '';
    $sqlParams = [
        'simpleUnitIo' => QubitTerm::LEVEL_UNIDAD_DOC_SIMPLE,
        'compoundUnitIo' => QubitTerm::LEVEL_UNIDAD_DOC_COMPUESTA,
        'lft' => $thisIoData->lft,
        'rgt' => $thisIoData->rgt,
        'repositoryId' => $thisIoData->repository_id
    ];

    /*
     * Apply sort
     */
    switch ($sortField)
    {
      case 'createdAt':
        $sqlTables[] = '`'.QubitObject::TABLE_NAME.'` obj';
        $sqlWheres[] = 'AND io.id = obj.id';
        $sqlSortField = 'obj.created_at';

        break;

      case 'dates.startDate':
        $sqlTables[] = '`'.QubitEvent::TABLE_NAME.'` event';
        $sqlWheres[] = 'AND io.id = event.information_object_id';
        $sqlSortField = 'event.start_date';

        break;

      case 'dates.endDate':
        $sqlSortField = 'event.end_date';

        break;

      case 'boxes':

      default:
        $sqlSortField = 'cast(box as unsigned), cast(exp as unsigned), cast(subexp AS unsigned)';

        break;
    }

    /*
     * Apply date range
     */
    $dateStart = $this->form->getValue('dateStart');
    $dateEnd = $this->form->getValue('dateEnd');
    if ($sortField !== 'createdAt' && (!empty($dateStart) || !empty($dateEnd)))
    {
      $sqlTables[] = '`'.QubitObject::TABLE_NAME.'` obj';
      $sqlWheres[] = 'AND io.id = obj.id';
    }
    if (!empty($dateStart) && !empty($dateEnd))
    {
      $sqlWheres[] = 'AND obj.created_at BETWEEN :start AND :end';
      $sqlParams['start'] = $dateStart;
      $sqlParams['end'] = $dateEnd;
    }
    else if (!empty($dateStart))
    {
      $sqlWheres[] = 'AND obj.created_at >= :start';
      $sqlParams['start'] = $dateStart;
    }
    else if (!empty($dateEnd))
    {
      $sqlWheres[] = 'AND obj.created_at <= :end';
      $sqlParams['end'] = $dateEnd;
    }

    $publicationStatusId = $this->form->getValue('publicationStatus');
    if (!empty($publicationStatusId))
    {
      $sqlTables[] = '`status` s';
      $sqlWheres[] = 'AND io.id = s.object_id AND s.status_id = '.$publicationStatusId;
    }

    /*
     * Count and return error if the result is too large (> 20k)
     */
    $sql = "SELECT COUNT(*) AS count FROM " . implode(', ', $sqlTables).' '
            . implode(' ', $sqlJoins)
            . " WHERE 1=1 " . implode(' ', $sqlWheres);
    $this->boxCount = QubitPdo::fetchOne($sql, $sqlParams)->count;

    $sql = "SELECT " . implode(', ', $sqlSelects)
            . " FROM " . implode(', ', $sqlTables).' '
            . implode(' ', $sqlJoins)
            . " WHERE 1=1 " . implode(' ', $sqlWheres)
            . " GROUP BY `identifier`"
            . " ORDER BY ". $sqlSortField ." ".$sortDirection;

    $boxes = array();

    /*
     * Create a box tree:
     * [box] -> [exp] -> [subexp] -> [items]
     */
    $rows = QubitPdo::fetchAll($sql, $sqlParams);
    $this->totalItems = count($rows);
    foreach($rows as $row)
    {
      $row->box = @number_format($row->box, 0, ',', '.');
      if (substr($row->exp, -1) === '/')
      {
        $row->exp = substr($row->exp, 0, -1);
      }
      $exps = explode('/', $row->exp);
      $tree = array_merge([$row->box], $exps);
      unset($tree[count($tree)-1]);
      $current = &$boxes;
      foreach ($tree as $item)
      {
        if (!isset($current[$item]))
        {
          $current[$item] = [];
        }
        $current = &$current[$item];
      }
      $current[] = [
        'depo' => $row->depo,
        'title' => $row->title,
        'identifier' => end($exps),
        'box' => $row->box
      ];
    }

    /*
     * Transform the box tree into a simple list, easier for the template to process:
     * [ type=box, value=128 ]
     * [ type=item, depo=, title=, identifier=, box= ]
     * [ type=item, depo=, title=, identifier=, box= ]
     * [ ... ]
     * [ type=exp, value=1, depth=1 ]
     * [ type=item, depo=, title=, identifier=, box= ]
     * [ type=item, depo=, title=, identifier=, box= ]
     * [ ...]
     * [ type=exp, value=1, depth=2]
     * [ type=item, depo=, title=, identifier=, box= ]
     * [ type=item, depo=, title=, identifier=, box= ]
     * [ ...]
     */
    $flatBoxes = [];
    $this->totalBoxes = count($boxes);
    foreach ($boxes as $key => $value)
    {
      $this->flattenBoxTree($key, $value, $flatBoxes);
    }

    return $flatBoxes;
  }

  private function flattenBoxTree($key, $value, &$acc = [], $depth = 0)
  {
    // Items
    if (isset($value['depo']))
    {
      $value['type'] = 'item';
      $acc[] = $value;
    // Exp or box
    }
    else
    {
      $acc[] = [
        'type' => $depth === 0 ? 'box' : 'exp',
        'value' => $key
      ];
      foreach ($value as $subkey => $subvalue)
      {
        $this->flattenBoxTree($subkey, $subvalue, $acc, $depth + 1);
      }
    }
  }
}
