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

class MassiveChangesViewMassiveChangesSaveAction extends sfAction
{
  public function execute($request)
  {

    $this->user = $this->context->user;

    if (!$this->user || !$this->user->isAuthenticated()) {
      QubitAcl::forwardUnauthorized();
    }

    $requestParameters = $request->getGetParameters();

    $criteria = new Criteria;
    $criteria->add(QubitMassiveChangesSave::ID, $requestParameters['massiveChangesSave']);
    $this->massiveChangeSave  = QubitMassiveChangesSave::getOne($criteria);

    $this->parameters = unserialize($this->massiveChangeSave->parameters);
    $this->jobName = $this->massiveChangeSave->jobName;

    $this->fields = array(
      'title' => $this->context->i18n->__('Title'),
      'levelOfDescription' => $this->context->i18n->__('Level of description'),
      'extentAndMedium' => $this->context->i18n->__('Extent and medium'),
      'scopeAndContent' => $this->context->i18n->__('Scope and content'),
      'notes' => $this->context->i18n->__('Notes'),
      'subjectAccessPoints' => $this->context->i18n->__('Subject access points'),
      'placeAccessPoints' => $this->context->i18n->__('Place access points'),
      'nameAccessPoints' => $this->context->i18n->__('Name access points (subjects)'),
      'publicationStatus' => $this->context->i18n->__('Publication status')
    );

    $this->option = array(
      'total' => $this->context->i18n->__('Match to the full content of the field'),
      'partial' => $this->context->i18n->__('Find and replace part of the field')
    );

    if ($this->jobName === 'xeMassiveChangesJob') {
      if (isset($this->parameters['params']['levelOfDescriptionId'])) {
        $criteria = new Criteria;
        $criteria->add(QubitTermI18n::ID, $this->parameters['params']['levelOfDescriptionId']);
        $criteria->add(QubitTermI18n::CULTURE, $this->context->user->getCulture());
        $this->levelOfDescriptionName = QubitTermI18n::getOne($criteria)->name;
      }

      if (isset($this->parameters['params']['subjectAccessPoints'])) {
        $this->subjectAccessPointsNames = array();

        foreach ($this->parameters['params']['subjectAccessPoints'] as $item) {
          $criteria = new Criteria;
          $criteria->add(QubitTermI18n::ID, $item);
          $criteria->add(QubitTermI18n::CULTURE, $this->context->user->getCulture());
          $this->subjectAccessPointsNames[] = QubitTermI18n::getOne($criteria)->name;
        }
      }

      if (isset($this->parameters['params']['placeAccessPoints'])) {
        $this->placeAccessPointsNames = array();

        foreach ($this->parameters['params']['placeAccessPoints'] as $item) {
          $criteria = new Criteria;
          $criteria->add(QubitTermI18n::ID, $item);
          $criteria->add(QubitTermI18n::CULTURE, $this->context->user->getCulture());
          $this->placeAccessPointsNames[] = QubitTermI18n::getOne($criteria)->name;
        }
      }

      if (isset($this->parameters['params']['nameAccessPoints'])) {
        $this->nameAccessPointsNames = array();

        foreach ($this->parameters['params']['nameAccessPoints'] as $item) {
          $criteria = new Criteria;
          $criteria->add(QubitActorI18n::ID, $item);
          $this->nameAccessPointsNames[] = QubitActorI18n::getOne($criteria)->authorizedFormOfName;
        }
      }

      if (isset($this->parameters['params']['publicationStatus'])) {
        $criteria = new Criteria;
        $criteria->add(QubitTermI18n::ID, $this->parameters['params']['publicationStatus']);
        $criteria->add(QubitTermI18n::CULTURE, $this->context->user->getCulture());
        $this->publicationStatusName = QubitTermI18n::getOne($criteria)->name;
      }

    }

    if ($this->jobName === 'xeMassiveChangesMultipleFieldsJob') {
      if (isset($this->parameters['params']['levelOfDescriptionId'])) {
        $criteria = new Criteria;
        $criteria->add(QubitTermI18n::ID, $this->parameters['params']['levelOfDescriptionId']);
        $criteria->add(QubitTermI18n::CULTURE, $this->context->user->getCulture());
        $this->levelOfDescriptionName = QubitTermI18n::getOne($criteria)->name;
      }

      if (isset($this->parameters['params']['termsSubjectAccessPointsId'])) {
        $this->subjectAccessPointsNames = array();

        foreach ($this->parameters['params']['termsSubjectAccessPointsId'] as $item) {
          $criteria = new Criteria;
          $criteria->add(QubitTermI18n::ID, $item);
          $criteria->add(QubitTermI18n::CULTURE, $this->context->user->getCulture());
          $this->subjectAccessPointsNames[] = QubitTermI18n::getOne($criteria)->name;
        }
      }

      if (isset($this->parameters['params']['termsPlaceAccessPointsId'])) {
        $this->placeAccessPointsNames = array();

        foreach ($this->parameters['params']['termsPlaceAccessPointsId'] as $item) {
          $criteria = new Criteria;
          $criteria->add(QubitTermI18n::ID, $item);
          $criteria->add(QubitTermI18n::CULTURE, $this->context->user->getCulture());
          $this->placeAccessPointsNames[] = QubitTermI18n::getOne($criteria)->name;
        }
      }

      if (isset($this->parameters['params']['termsNameAccessPointsId'])) {
        $this->nameAccessPointsNames = array();

        foreach ($this->parameters['params']['termsNameAccessPointsId'] as $item) {
          $criteria = new Criteria;
          $criteria->add(QubitActorI18n::ID, $item);
          $this->nameAccessPointsNames[] = QubitActorI18n::getOne($criteria)->authorizedFormOfName;
        }
      }

      if (isset($this->parameters['params']['publicationStatus'])) {
        $criteria = new Criteria;
        $criteria->add(QubitTermI18n::ID, $this->parameters['params']['publicationStatus']);
        $criteria->add(QubitTermI18n::CULTURE, $this->context->user->getCulture());
        $this->publicationStatusName = QubitTermI18n::getOne($criteria)->name;
      }
    }
  }
}
