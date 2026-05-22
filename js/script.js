function getFirstPropKey(obj) {
    var first;
    for (var key in obj) {
        if (obj.hasOwnProperty(key) && typeof(key) !== 'function') {
            first = key;
            break;
        }
    }
    return first;
}

String.prototype.ucfirst = function(notrim) {
    notrim = notrim || false;
    var s = notrim ? this : this.replace(/(?:(?:^|\n)\s+|\s+(?:$|\n))/g,'').replace(/\s+/g,' ');
    return s.length > 0 ? s.charAt(0).toUpperCase() + s.slice(1) : s;
};

(function( $ ) {

    var ConditionTypes = BxdPriceConditionTypes || {};
    var Logic = BxdPriceConditionGroupLogic || {};
    var nextGroupId = 0;
    var nextConditionId = 0;
    function getNextGroupId(){
        nextGroupId++;
        return 'g' + nextGroupId;
    }
    function getNextConditionId() {
        nextConditionId++;
        return 'c' + nextConditionId;
    }
    function getNextLogic(obj, logic) {
        var nextLogic, find = false;
        for (var key in obj) {
            if (obj.hasOwnProperty(key) && typeof(key) !== 'function') {
                if (!find) {
                    if (key == logic) {
                        find = true;
                    }
                } else {
                    nextLogic = key;
                    break;
                }
            }
        }
        if (!nextLogic) {
            nextLogic = getFirstPropKey(obj);
        }
        return nextLogic;
    }

    var getCompareList = function(conditionType, groupId, conditionId) {
        var options = '<option value="">выберите условие</option>';
        for (var id in conditionType.compare) {
            if (conditionType.compare.hasOwnProperty(id)) {
                var name = conditionType.compare[id];
                options += '<option value="' + id + '">' + name + '</option>';
            }
        }
        return '<select class="compare-list" name="groups[' + groupId + '][conditions][' + conditionId + '][compare]" >' + options + '</select>';
    };
    var getConditionList = function() {
        var options = '<option value="">Выберите условие</option>';
        for (var type in ConditionTypes) {
            if (ConditionTypes.hasOwnProperty(type)) {
                var ConditionType = ConditionTypes[type];
                options += '<option value="' + type + '">' + ConditionType.name.ucfirst() + '</option>';
            }
        }
        return '<select class="condition-list">' + options + '</select>' ;
    };

    var getWidget = function(conditionType, groupId, conditionId) {
        var html;
        if (conditionType.widgetType == 'list'){
            var options = '';
            for (var id in conditionType.values) {
                if (conditionType.values.hasOwnProperty(id)) {
                    var name = conditionType.values[id];
                    options += '<option value="' + id + '">' + name + '</option>';
                }
            }
            html = '<select name="groups[' + groupId + '][conditions][' + conditionId + '][value]">' + options + '</select>';
        } else {
			var id = 'groups_' + groupId + '_' + conditionId + '_' + (10*Math.random()) ;
            html = '<input type="text" name="groups[' + groupId + '][conditions][' + conditionId + '][value]" id="' + id + '" ';
			if (conditionType.type==0) {
				html += ' class="bxdcalendar-input"';
				
				// Привязка календаря через делегирование
						setTimeout(function() { // ждем вставки в DOM
							var container = document.querySelector('.top-group.condition-group');
							if (container) {
								BX.bindDelegate(container, 'click', { tagName: 'INPUT', className: 'bxdcalendar-input' }, function(e) {
									BX.calendar({ node: this, field: this, bTime: true });
								});
							}
						}, 0);
			}
			html += '>';
		
        }
        return html;
    };

    function addGroup($group) {
        var $conditionList = $group.children('.condition-rules-list');
        var $id = $group.children('.field-group-id');
        var $logic = $group.children('.field-group-logic');
        var id = getNextGroupId();
        var logic = getFirstPropKey(Logic);
        var parentId = $id.val();
        var parentLogic = $logic.val();
        var html = '';
        if ($conditionList.children().length) {
            html += '<div class="logic logic-' + parentLogic + '">' + Logic[parentLogic] + '</div>';
        }
        html += '<div class="condition-group adm-detail-content-item-block">'
            + '<input class="field-group-id" type="hidden" name="groups[' + id + '][id]" value="' + id + '">'
            + '<input class="field-group-is-new" type="hidden" name="groups[' + id + '][is_new]" value="1">'
            + '<input class="field-group-logic" type="hidden" name="groups[' + id + '][logic]" value="' + logic + '">'
            + '<input class="field-group-parent-id" type="hidden" name="groups[' + id + '][parent_id]" value="' + parentId + '">'
            + '<div class="condition-rules-list"></div>'
            + '<div class="add-rule">Добавить условие</div>'
            + '<div class="add-group">Добавить группу условий </div>'
            + '<div class="delete">✕</div>'
            + '</div>';
        $conditionList.append(html);
    }

    function addCondition($group, type) {
        var $conditionList = $group.children('.condition-rules-list');
        var $id = $group.children('.field-group-id');
        var $logic = $group.children('.field-group-logic');
        var logic = getFirstPropKey(Logic);
        var groupId = $id.val();
        var conditionId = getNextConditionId();
        var parentLogic = $logic.val();
        var conditionType = ConditionTypes[type];
        var html = '';
        if ($conditionList.children().length) {
            html += '<div class="logic logic-' + parentLogic + '">' + Logic[parentLogic] + '</div>';
        }
        html += '<div class="rule">'
            + '<input name="groups[' + groupId + '][conditions][' + conditionId + '][id]" type="hidden" value="' + conditionId + '">'
            + '<input name="groups[' + groupId + '][conditions][' + conditionId + '][group_id]" type="hidden" value="' + groupId  +  '">'
            + '<input name="groups[' + groupId + '][conditions][' + conditionId + '][type]" type="hidden" value="' + type + '">'
            + '<input name="groups[' + groupId + '][conditions][' + conditionId + '][is_new]" type="hidden" value="1">'
            + '<div class="rule-name">' + conditionType.name.ucfirst() + '</div>'
            + getCompareList(conditionType, groupId, conditionId)
            + getWidget(conditionType, groupId, conditionId)
            + '<div class="delete">✕</div>'
            + '</div>';
        $conditionList.append(html);
    }

    $(function() {
        var $conditions = $('#price-conditions');
        var $form = $conditions.closest('form');
        $conditions
            .on('click', '.add-rule', function(){
                $(this).after(getConditionList()).hide();
            })
            .on('click', '.add-group', function(){
                var $this = $(this);
                var $group = $this.closest('.condition-group');
                addGroup($group);
            })
            .on('change', '.condition-list', function() {
                var $this = $(this);
                var type = $this.val();
                var $group = $this.closest('.condition-group');
                addCondition($group, type);
                $this.prev().show();
                $this.removeClass('condition-list').remove();
            })
            .on('blur', '.condition-list', function(){
                var $this = $(this);
                $this.prev().show();
                $this.remove();
            })
            .on('click', '.logic', function() {
                var $this = $(this);
                var $parent = $this.parent();
                var $logic = $parent.siblings('.field-group-logic');
                var logic = $logic.val();
                var nextLogic = getNextLogic(Logic, logic);
                $logic.val(nextLogic);
                $parent.children('.logic').text(Logic[nextLogic])
                    .toggleClass('logic-' + logic + ' logic-' + nextLogic);
            })
            .on('click', '.delete', function(){
                var $this = $(this);
                var $parent = $this.parent();
                if ($parent.hasClass('rule')){
                    $parent.data('id');
                } else if($parent.hasClass('condition-group')){

                }

                if (!$parent.index()) {
                    $parent.next().remove();
                } else {
                    $parent.prev().remove();
                }
                $parent.remove();
            });

        $conditions.on('change', '.rule select, .rule input[type="text"]', function(){
            var $e = $(this);
            if ($e.val()) {
                $e.css('border-color', '');
            }
        });

        $form.find('input[type="submit"]').filter('[name="save"], [name="apply"]').click(function() {
            var valid = true;
            $conditions.find('.rule').find('select, input[type="text"]').each(function(i, e){
                var $e = $(e);
                if (!$e.val()) {
                    $e.css('border-color', 'red');
                    valid = false;
                } else {
                    $e.css('border-color', '');
                }
            });
           return valid;
        });

    });
})(jQuery);