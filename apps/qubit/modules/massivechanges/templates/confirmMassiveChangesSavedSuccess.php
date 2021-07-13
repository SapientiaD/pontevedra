<?php decorate_with('layout_1col.php') ?>

<?php slot('title') ?>

<div class="alert alert-info">
  <?php echo __('The following changes apply to the selected clipboard.') ?>
  <strong><?php echo $params['password'] ?></strong>
</div>

<h1><?php echo __('Massive changes') ?></h1>

<?php end_slot() ?>

<?php slot('content') ?>

<?php echo $form->renderFormTag(url_for(array('module' => 'massivechanges', 'action' => 'confirmMassiveChangesSaved'))) ?>
<?php echo $form->renderHiddenFields() ?>

<div id="content">

  <fieldset class="collapsible">
    <div class="fieldset-wrapper">

      <?php if ($jobName === 'xeMassiveChangesJob') : ?>

        <?php if ($parameters['params']['field'] === 'levelOfDescription') : ?>
          <p>
            <strong><?php echo __('Field') . ': ' ?></strong>
            <?php echo $fields[$parameters['params']['field']] ?>
          </p>
          <p>
            <strong><?php echo __('Value') . ': ' ?></strong>
            <?php echo $levelOfDescriptionName ?>
          </p>
          <?php if ($parameters['params']['concatenateTitle'] === true) : ?>
            <p>
              <?php echo __('Concatenate date to title') . ': ' ?>
              <?php echo __('Yes') ?>
            </p>
          <?php endif ?>
        <?php endif; ?>

        <?php if ($parameters['params']['action'] === 'update') : ?>
          <p>
            <strong><?php echo __('Field') . ': ' ?></strong>
            <?php echo $fields[$parameters['params']['field']] ?>
          </p>
          <p>
            <strong><?php echo __('Value') . ': ' ?></strong>
            <?php echo $parameters['params']['update'] ?>
          </p>
          <?php if ($parameters['params']['concatenateTitle'] === true) : ?>
            <p>
              <strong><?php echo __('Concatenate date to title') . ': ' ?></strong>
              <?php echo __('Yes') ?>
            </p>
          <?php endif ?>
        <?php endif; ?>

        <?php if ($parameters['params']['action'] === 'replace') : ?>
          <p>
            <strong><?php echo __('Field') . ': ' ?></strong>
            <?php echo $fields[$parameters['params']['field']] ?>
          </p>
          <p>
            <strong><?php echo __('Option') . ': ' ?></strong>
            <?php echo $option[$parameters['params']['option']] ?>
          </p>
          <p>
            <strong><?php echo __('Search') . ': ' ?></strong>
            <?php echo $parameters['params']['search'] ?>
          </p>
          <p>
            <strong><?php echo __('Replace') . ': ' ?></strong>
            <?php echo $parameters['params']['replace'] ?>
          </p>
          <?php if ($parameters['params']['concatenateTitle'] === true) : ?>
            <p>
              <strong><?php echo __('Concatenate date to title') . ': ' ?></strong>
              <?php echo __('Yes') ?>
            </p>
          <?php endif ?>
          <?php if ($parameters['params']['caseSensitive'] === true) : ?>
            <p>
              <strong><?php echo __('Case sensitive') . ': ' ?></strong>
              <?php echo __('Yes') ?>
            </p>
          <?php endif ?>
        <?php endif; ?>

        <?php if ($parameters['params']['action'] === 'concatenateDate') : ?>
          <p>
            <strong><?php echo __('Field') . ': ' ?></strong>
            <?php echo $fields[$parameters['params']['field']] ?>
          </p>
          <p>
            <strong><?php echo __('Concatenate date to title') . ': ' ?></strong>
            <?php echo __('Yes') ?>
          </p>
        <?php endif; ?>

        <?php if ($parameters['params']['field'] === 'notes') : ?>
          <p>
            <strong><?php echo __('Field') . ': ' ?></strong>
            <?php echo $fields[$parameters['params']['field']] ?>
          </p>
          <p>
            <strong><?php echo __('Note content') . ': ' ?></strong>
            <?php echo $parameters['params']['noteContent'] ?>
          </p>
        <?php endif; ?>

        <?php if ($parameters['params']['field'] === 'subjectAccessPoints') : ?>
          <p>
            <strong><?php echo __('Field') . ': ' ?></strong>
            <?php echo $fields[$parameters['params']['field']] ?>
          </p>
          <?php foreach ($subjectAccessPointsNames as $item) : ?>
            <p>
              <strong><?php echo __('Value') . ': ' ?></strong>
              <?php echo $item ?>
            </p>
          <?php endforeach; ?>
        <?php endif; ?>

        <?php if ($parameters['params']['field'] === 'placeAccessPoints') : ?>
          <p>
            <strong><?php echo __('Field') . ': ' ?></strong>
            <?php echo $fields[$parameters['params']['field']] ?>
          </p>
          <?php foreach ($placeAccessPointsNames as $item) : ?>
            <p>
              <strong><?php echo __('Value') . ': ' ?></strong>
              <?php echo $item ?>
            </p>
          <?php endforeach; ?>
        <?php endif; ?>

        <?php if ($parameters['params']['field'] === 'nameAccessPoints') : ?>
          <p>
            <strong><?php echo __('Field') . ': ' ?></strong>
            <?php echo $fields[$parameters['params']['field']] ?>
          </p>
          <?php foreach ($nameAccessPointsNames as $item) : ?>
            <p>
              <strong><?php echo __('Value') . ': ' ?></strong>
              <?php echo $item ?>
            </p>
          <?php endforeach; ?>
        <?php endif; ?>

        <?php if ($parameters['params']['field'] === 'publicationStatus') : ?>
          <p>
            <strong><?php echo __('Field') . ': ' ?></strong>
            <?php echo $fields[$parameters['params']['field']] ?>
          </p>
          <p>
            <strong><?php echo __('Value') . ': ' ?></strong>
            <?php echo $publicationStatusName ?>
          </p>
        <?php endif; ?>

      <?php endif; ?>

      <?php if ($jobName === 'xeMassiveChangesMultipleFieldsJob') : ?>

        <?php if (isset($parameters['params']['updateTitle'])) : ?>
          <div class="fieldset-wrapper">
            <p>
              <strong><?php echo __('Field') . ': ' ?></strong>
              <?php echo $fields['title'] ?>
            </p>
            <p>
              <strong><?php echo __('Value') . ': ' ?></strong>
              <?php echo $parameters['params']['updateTitle'] ?>
            </p>
            <?php if ($parameters['params']['concatenateTitle'] === true) : ?>
              <p>
                <strong><?php echo __('Concatenate date to title') . ': ' ?></strong>
                <?php echo __('Yes') ?>
              </p>
            <?php endif ?>
          </div>
        <?php endif; ?>

        <?php if (isset($parameters['params']['searchTitle']) and isset($parameters['params']['replaceTitle'])) : ?>
        <div class="fieldset-wrapper">
          <p>
            <strong><?php echo __('Field') . ': ' ?></strong>
            <?php echo $fields['title'] ?>
          </p>
          <p>
            <strong><?php echo __('Option') . ': ' ?></strong>
            <?php echo $option[$parameters['params']['optionTitle']] ?>
          </p>
          <p>
            <strong><?php echo __('Search') . ': ' ?></strong>
            <?php echo $parameters['params']['searchTitle'] ?>
          </p>
          <p>
            <strong><?php echo __('Replace') . ': ' ?></strong>
            <?php echo $parameters['params']['replaceTitle'] ?>
          </p>
          <?php if ($parameters['params']['concatenateTitle'] === true) : ?>
            <p>
              <strong><?php echo __('Concatenate date to title') . ': ' ?></strong>
              <?php echo __('Yes') ?>
            </p>
          <?php endif; ?>
          <?php if ($parameters['params']['caseSensitiveTitle'] === true) : ?>
            <p>
              <strong><?php echo __('Case sensitive') . ': ' ?></strong>
              <?php echo __('Yes') ?>
            </p>
          <?php endif ?>
        </div>
      <?php endif; ?>

      <?php if (isset($parameters['params']['concatenateDate'])) : ?>
        <div class="fieldset-wrapper">
          <p>
            <strong><?php echo __('Field') . ': ' ?></strong>
            <?php echo $fields['title'] ?>
          </p>
          <p>
            <strong><?php echo __('Concatenate date to title') . ': ' ?></strong>
            <?php echo __('Yes') ?>
          </p>
        </div>
      <?php endif; ?>

      <?php if (isset($parameters['params']['levelOfDescriptionId'])) : ?>
       <div class="fieldset-wrapper">
        <p>
          <strong><?php echo __('Field') . ': ' ?></strong>
          <?php echo $fields['levelOfDescription'] ?>
        </p>
        <p>
          <strong><?php echo __('Value') . ': ' ?></strong>
          <?php echo $levelOfDescriptionName ?>
        </p>
      </div>
    <?php endif; ?>

    <?php if (isset($parameters['params']['updateExtentAndMedium'])) : ?>
      <div class="fieldset-wrapper">
        <p>
          <strong><?php echo __('Field') . ': ' ?></strong>
          <?php echo $fields['extentAndMedium'] ?>
        </p>
        <p>
          <strong><?php echo __('Value') . ': ' ?></strong>
          <?php echo $parameters['params']['updateExtentAndMedium'] ?>
        </p>
      </div>
    <?php endif; ?>

    <?php if (isset($parameters['params']['searchExtentAndMedium']) and isset($parameters['params']['replaceExtentAndMedium'])) : ?>
    <div class="fieldset-wrapper">
      <p>
        <strong><?php echo __('Field') . ': ' ?></strong>
        <?php echo $fields['extentAndMedium'] ?>
      </p>
      <p>
        <strong><?php echo __('Option') . ': ' ?></strong>
        <?php echo $option[$parameters['params']['optionExtentAndMedium']] ?>
      </p>
      <p>
        <strong><?php echo __('Search') . ': ' ?></strong>
        <?php echo $parameters['params']['searchExtentAndMedium'] ?>
      </p>
      <p>
        <strong><?php echo __('Replace') . ': ' ?></strong>
        <?php echo $parameters['params']['replaceExtentAndMedium'] ?>
      </p>
      <?php if ($parameters['params']['caseSensitiveExtentAndMedium'] === true) : ?>
        <p>
          <strong><?php echo __('Case sensitive') . ': ' ?></strong>
          <?php echo __('Yes') ?>
        </p>
      <?php endif ?>
    </div>
  <?php endif; ?>

  <?php if (isset($parameters['params']['updateScopeAndContent'])) : ?>
    <div class="fieldset-wrapper">
      <p>
        <strong><?php echo __('Field') . ': ' ?></strong>
        <?php echo $fields['scopeAndContent'] ?>
      </p>
      <p>
        <strong><?php echo __('Value') . ': ' ?></strong>
        <?php echo $parameters['params']['updateScopeAndContent'] ?>
      </p>
    </div>
  <?php endif; ?>

  <?php if (isset($parameters['params']['searchScopeAndContent']) and isset($parameters['params']['replaceScopeAndContent'])) : ?>
  <div class="fieldset-wrapper">
    <p>
      <strong><?php echo __('Field') . ': ' ?></strong>
      <?php echo $fields['scopeAndContent'] ?>
    </p>
    <p>
      <strong><?php echo __('Option') . ': ' ?></strong>
      <?php echo $option[$parameters['params']['optionScopeAndContent']] ?>
    </p>
    <p>
      <strong><?php echo __('Search') . ': ' ?></strong>
      <?php echo $parameters['params']['searchScopeAndContent'] ?>
    </p>
    <p>
      <strong><?php echo __('Replace') . ': ' ?></strong>
      <?php echo $parameters['params']['replaceScopeAndContent'] ?>
    </p>
    <?php if ($parameters['params']['caseSensitiveScopeAndContent'] === true) : ?>
      <p>
        <strong><?php echo __('Case sensitive') . ': ' ?></strong>
        <?php echo __('Yes') ?>
      </p>
    <?php endif ?>
  </div>
<?php endif; ?>

<?php if (isset($parameters['params']['noteContent'])) : ?>
  <div class="fieldset-wrapper">
    <p>
      <strong><?php echo __('Field') . ': ' ?></strong>
      <?php echo $fields['notes'] ?>
    </p>
    <p>
      <strong><?php echo __('Value') . ': ' ?></strong>
      <?php echo $parameters['params']['noteContent'] ?>
    </p>
  </div>
<?php endif; ?>

<?php if (isset($parameters['params']['termsSubjectAccessPointsId'])) : ?>
 <div class="fieldset-wrapper">
  <p>
    <strong><?php echo __('Field') . ': ' ?></strong>
    <?php echo $fields['subjectAccessPoints'] ?>
  </p>
  <?php foreach ($subjectAccessPointsNames as $item) : ?>
   <p>
    <strong><?php echo __('Value') . ': ' ?></strong>
    <?php echo $item ?>
  </p>
<?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (isset($parameters['params']['termsPlaceAccessPointsId'])) : ?>
  <div class="fieldset-wrapper">
    <p>
      <strong><?php echo __('Field') . ': ' ?></strong>
      <?php echo $fields['placeAccessPoints'] ?>
    </p>
    <?php foreach ($placeAccessPointsNames as $item) : ?>
      <p>
        <strong><?php echo __('Value') . ': ' ?></strong>
        <?php echo $item ?>
      </p>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if (isset($parameters['params']['termsNameAccessPointsId'])) : ?>
  <div class="fieldset-wrapper">
    <p>
      <strong><?php echo __('Field') . ': ' ?></strong>
      <?php echo $fields['nameAccessPoints'] ?>
    </p>
    <?php foreach ($nameAccessPointsNames as $item) : ?>
      <p>
        <strong><?php echo __('Value') . ': ' ?></strong>
        <?php echo $item ?>
      </p>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if (isset($parameters['params']['publicationStatus'])) : ?>
  <p>
    <strong><?php echo __('Field') . ': ' ?></strong>
    <?php echo $fields['publicationStatus'] ?>
  </p>
  <p>
    <strong><?php echo __('Value') . ': ' ?></strong>
    <?php echo $publicationStatusName ?>
  </p>
<?php endif; ?>

<?php endif ?>
</div>

</div>

<section class="actions">
  <ul>
    <li><?php echo link_to(__('Cancel'), array('module' => 'massivechanges', 'action' => 'browse'), array('class' => 'c-btn c-btn-delete')) ?></li>
  </ul>
  <ul>
    <li><input class="c-btn c-btn-submit" type="submit" value="<?php echo __('Process') ?>" /></li>
  </ul>
</section>

</form>

<?php end_slot() ?>
