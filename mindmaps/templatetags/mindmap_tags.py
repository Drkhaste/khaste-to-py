from django import template
from django.utils.safestring import mark_safe
from mindmaps.models import MindMap

register = template.Library()

@register.simple_tag
def render_mindmap(mindmap_id):
    try:
        mindmap = MindMap.objects.get(id=mindmap_id)
        # We'll use a template for rendering the actual HTML
        from django.template.loader import render_to_string
        return render_to_string('mindmaps/mindmap_component.html', {'mindmap': mindmap})
    except MindMap.DoesNotExist:
        return ""
