from django.shortcuts import render, get_object_or_404
from .models import MindMap

def mindmap_detail(request, pk):
    mindmap = get_object_or_404(MindMap, pk=pk)
    return render(request, 'mindmaps/mindmap_render.html', {'mindmap': mindmap})
