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

class MassiveChangesDeleteMassiveChangesSaveAction extends sfAction
{
  public function execute($request)
  {
    if (!$this->getUser()->isAuthenticated())
    {
      return sfView::NONE;
    }

    $requestParameters = $request->getGetParameters();

    $save = QubitMassiveChangesSave::getById($requestParameters['massiveChangesSave']);

    $id = $save->getId();

    $save->delete();

    $messageText = '<strong>Clipboard deleted </strong><b>%1%</b>.';

    $message = $this->context->i18n->__($messageText, array('%1%' => $id));
    $this->context->getUser()->setFlash('notice', $message);

    $this->redirect(array('module' => 'massivechanges', 'action' => 'browseMassiveChangesSaved'));
  }
}
