from django.shortcuts import render, get_object_or_404
from django.contrib.auth.decorators import login_required
from django.http import JsonResponse
from django.utils import timezone
from datetime import timedelta
from .models import LeitnerBox, UserProgress
from courses.models import Flashcard

@login_required
def dashboard(request):
    boxes = LeitnerBox.objects.all()
    # Logic to calculate counts per box for the current user
    # Simplified for now, will be handled in template/context
    return render(request, 'leitner/dashboard.html', {'boxes': boxes})

@login_required
def study_view(request, box_id, mode):
    box = get_object_or_404(LeitnerBox, id=box_id)
    # Mode logic: learn, 24h, 3d
    # This will match the logic in simple-leitner/frontend/frontend.php
    return render(request, 'leitner/study.html', {'box': box, 'mode': mode})

@login_required
def record_progress(request):
    if request.method == 'POST':
        card_id = request.POST.get('card_id')
        box_id = request.POST.get('box_id')
        status = int(request.POST.get('status'))

        card = get_object_or_404(Flashcard, id=card_id)
        box = get_object_or_404(LeitnerBox, id=box_id)

        now = timezone.now()
        if status == 1:
            next_review = now
        elif status == 2:
            next_review = now + timedelta(days=1)
        elif status == 3:
            next_review = now + timedelta(days=3)
        else:
            next_review = now

        progress, created = UserProgress.objects.get_or_create(
            user=request.user,
            card=card,
            defaults={'box': box}
        )
        progress.box = box
        progress.next_review = next_review
        progress.last_status = status
        progress.save()

        return JsonResponse({'success': True})
    return JsonResponse({'success': False}, status=400)
