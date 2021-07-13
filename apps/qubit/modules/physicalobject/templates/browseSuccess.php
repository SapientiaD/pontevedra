<?php if (isset($pager) && $pager->getNbResults()): ?>
  <?php decorate_with('layout_2col') ?>
<?php else: ?>
  <?php decorate_with('layout_1col') ?>
<?php endif; ?>

<?php use_helper('Date') ?>

<?php slot('title') ?>
  <h1><?php echo __('Browse %1%', array('%1%' => sfConfig::get('app_ui_label_physicalobject'))) ?></h1>
<?php end_slot() ?>

<?php slot('before-content') ?>
  <section class="header-options">
    <div class="row">
      <div class="span6">
        <?php echo get_component('search', 'inlineSearch', array(
          'label' => __('Search physical objects'))) ?>
      </div>
    </div>
  </section>
<?php end_slot() ?>

<?php if (isset($pager) && $pager->getNbResults()): ?>

  <?php slot('sidebar') ?>
    <section id="facets">

      <div class="visible-phone facets-header">
        <a class="x-btn btn-wide">
          <i class="icon-filter"></i>
          <?php echo __('Filters') ?>
        </a>
      </div>

      <div class="content">

        <h3><?php echo sfConfig::get('app_ui_label_facetstitle') ?></h3>

        <?php echo get_partial('search/aggregation', array(
          'id' => '#facet-languages',
          'label' => __('Language'),
          'name' => 'languages',
          'aggs' => $aggs,
          'filters' => $search->filters)) ?>

        <?php echo get_partial('search/aggregation', array(
          'id' => '#facet-containertype',
          'label' => __('Container type'),
          'name' => 'types',
          'aggs' => $aggs,
          'filters' => $search->filters)) ?>

      </div>

    </section>

  <?php end_slot() ?>

<?php endif; ?>

<?php slot('before-content') ?>

  <section class="header-options">
    <div class="row">
      <div class="span6">
        <?php echo get_component('search', 'inlineSearch', array(
          'label' => __('Search %1%', array('%1%' => strtolower(sfConfig::get('app_ui_label_physicalobject')))))) ?>
      </div>
    </div>
  </section>

<?php end_slot() ?>

<?php slot('content') ?>

  <div class="row">
    <div class="span6">
      <?php echo get_component('search', 'inlineSearch', array(
        'label' => __('Search %1%', array('%1%' => strtolower(sfConfig::get('app_ui_label_physicalobject')))))) ?>
      </div>
    </div>
  </section>

<?php end_slot() ?>

<?php slot('content') ?>
  <table class="table table-bordered sticky-enabled">
    <thead>
      <tr>
        <th class="sortable">
          <?php echo link_to(__('Name'), array('sort' => ('nameUp' == $sf_request->sort) ? 'nameDown' : 'nameUp') + $sf_data->getRaw('sf_request')->getParameterHolder()->getAll(), array('title' => __('Sort'), 'class' => 'sortable')) ?>
          <?php if ('nameUp' == $sf_request->sort): ?>
            <?php echo image_tag('up.gif', array('alt' => __('Sort ascending'))) ?>
          <?php elseif ('nameDown' == $sf_request->sort): ?>
            <?php echo image_tag('down.gif', array('alt' => __('Sort descending'))) ?>
          <?php endif; ?>
        </th><th class="sortable">
          <?php echo link_to(__('Location'), array('sort' => ('locationUp' == $sf_request->sort) ? 'locationDown' : 'locationUp') + $sf_data->getRaw('sf_request')->getParameterHolder()->getAll(), array('title' => __('Sort'), 'class' => 'sortable')) ?>
          <?php if ('locationUp' == $sf_request->sort): ?>
            <?php echo image_tag('up.gif', array('alt' => __('Sort ascending'))) ?>
          <?php elseif ('locationDown' == $sf_request->sort): ?>
            <?php echo image_tag('down.gif', array('alt' => __('Sort descending'))) ?>
          <?php endif; ?>
        </th><th>
          <?php echo __('Type') ?>
        </th>
      </tr>
    </thead><tbody>
      <?php foreach ($pager->getResults() as $item): ?>
        <?php $doc = $item->getData() ?>
        <tr class="<?php echo 0 == @++$row % 2 ? 'even' : 'odd' ?>">
          <td>
            <?php echo link_to($doc['i18n'][$culture]['name'], array('module' => 'physicalobject', 'slug' => $doc['slug'])) ?>
          </td>
          <td>
            <?php echo $doc['i18n'][$culture]['location'] ?>
          </td>
          <td>
            <?php echo QubitTerm::getById($doc['type_id'])->getName(array('culture' => $cultute)) ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php end_slot() ?>

<?php slot('after-content') ?>
  <?php echo get_partial('default/pager', array('pager' => $pager)) ?>

  <?php if ($sf_user->hasCredential(array('contributor', 'editor', 'administrator'), false)): ?>
    <section class="actions">
      <ul>
        <li><?php echo link_to(__('Add new'), array('module' => 'physicalobject', 'action' => 'add'), array('class' => 'c-btn')) ?></li>
        <li><?php echo link_to(__('Export storage report'), array('module' => 'physicalobject', 'action' => 'holdingsReportExport'), array('class' => 'c-btn')) ?></li>
      </ul>
    </section>
  <?php endif; ?>
<?php end_slot() ?>
