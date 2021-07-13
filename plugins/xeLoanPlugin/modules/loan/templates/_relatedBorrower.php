<?php $sf_response->addJavaScript('/vendor/yui/datasource/datasource-min') ?>
<?php $sf_response->addJavaScript('/vendor/yui/container/container-min') ?>
<?php $sf_response->addJavaScript('/vendor/yui/tabview/tabview-min') ?>
<?php $sf_response->addJavaScript('dialog') ?>
<?php $sf_response->addJavaScript('multiDelete') ?>

<?php use_helper('Javascript'); ?>

<div class="section">
    <table id="relatedBorrowerDisplay" class="table table-bordered">
        <caption>
            <?php echo __('Related borrowers') ?>
        </caption>
        <thead>
            <tr>
                <th colspan="2">
                    <?php echo __('Authorized form of name') ?>
                </th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($relatedBorrowerRecord as $item): ?>
                <tr class="<?php echo 0 == @@++$row %2 ? 'even' : 'odd' ?> related_obj_<?php echo $item->id ?>" id="<?php echo url_for(array($item, 'module' => 'loan', 'action' => 'relatedBorrower')) ?>">
                    <td>
                        <?php echo render_title($item->object) ?>
                    </td>
                    <td style="text-align: center;">
                        <input class="multiDelete" name="deleteRelations[]" type="checkbox" value="<?php echo url_for(array($item, 'module' => 'relation')) ?>"/>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

<?php

// Template for new display table rows
$editHtml = image_tag('pencil', array('alt' => 'edit', 'style' => 'align: top'));

$rowTemplate = json_encode(<<<value
<tr id="{{$form->getWidgetSchema()->generateName('id')}}">
  <td>
    {{$form->resource->renderName()}}
  </td><td style="text-align: right">
    $editHtml <button class="delete-small" name="delete" type="button"/>
  </td>
</tr>

value
);

echo javascript_tag(<<<content
Drupal.behaviors.relatedAuthorityRecord = {
  attach: function (context)
    {
      // Define dialog
      var dialog = new QubitDialog('relatedBorrower', {
        'displayTable': 'relatedBorrowerDisplay',
        'newRowTemplate': $rowTemplate,
        'relationTableMap': function (response)
          {
            response.resource = response.object;

            return response;
          } });

      // Add edit button to rows
      jQuery('#relatedBorrowerDisplay tr[id]', context)
        .click(function ()
          {
            dialog.open(this.id);
          })
        .find('td:last')
        .prepend('$editHtml');

      // Load primary contact data when a new item is selected
      jQuery('#relatedBorrower .yui-ac-input').on('itemSelected', function (e)
        {
          dialog.loadData(e.itemValue + '/primaryContact', function ()
            {
              dialog.yuiDialog.show();
            });
        });

    } }

content
) ?>

 <!-- NOTE dialog.js wraps this *entire* table in a YUI dialog -->
  <div class="section" id="relatedBorrower">

    <h3><?php echo __('Related borrower record') ?></h3>
        <?php echo $form->renderHiddenFields() ?>

    <div id="contactInformationRelationTabView" class="yui-navset">

        <ul class="yui-nav">

            <li class="selected"><a href="#contactInformationRelation_Tab1"><em><?php echo __('Main') ?></em></a></li>
            <li><a href="#contactInformationRelation_Tab2"><em><?php echo __('Physical location') ?></em></a></li>
            <li><a href="#contactInformationRelation_Tab3"><em><?php echo __('Other details') ?></em></a></li>

        </ul>

        <div class="yui-content">

            <div id="contactInformationRelation_Tab1">
                <?php echo $form->resource
                      ->label(__('Authorized form of name'))
                      ->renderLabel() ?>
                <?php echo $form->resource->render(array('class' => 'form-autocomplete')) ?>
                <?php echo $form->resource
                  ->help(__('This is the legal entity field and provides the contact information for the person(s) or the institution that borrows the materials. It has the option of multiple instances and provides the option of creating more than one contact record using the same form.'))
                  ->renderHelp() ?>
                    <input class="add" type="hidden" value="<?php echo url_for(array('module' => 'borrower', 'action' => 'add')) ?> #authorizedFormOfName"/>
                    <input class="list" type="hidden" value="<?php echo url_for(array('module' => 'borrower', 'action' => 'autocomplete')) ?>"/>

                <?php echo $form->contactPerson
                            ->label(__('Name'))
                            ->renderRow() ?>

                <?php echo $form->firstSurname->renderRow() ?>

                <?php echo $form->secondSurname->renderRow() ?>

                <?php echo $form->institution->renderRow() ?>

                <?php echo $form->department->renderRow() ?>

            </div>

            <div id="contactInformationRelation_Tab2">
                <?php echo $form->streetAddress->renderRow() ?>

                <?php echo $form->region
                  ->label(__('Region/province'))
                  ->renderRow() ?>

                <?php echo $form->countryCode
                  ->label(__('Country'))
                  ->renderRow() ?>

                <?php echo $form->postalCode->renderRow() ?>

            </div>

            <div id="contactInformationRelation_Tab3">
                <?php echo $form->telephone->renderRow() ?>
                <?php echo $form->fax
                            ->label(__('Extension'))
                            ->renderRow() ?>
                <?php echo $form->email->renderRow() ?>
            </div>
        </div>

    </div>

  </div>

</div>
