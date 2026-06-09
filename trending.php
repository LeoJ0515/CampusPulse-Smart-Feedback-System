<?php
/**
 * Trending Feedback - CampusPulse
 *
 * Displays the highest ranked approved feedback using the reusable
 * Trending Feedback Ranking Component.
 */

require_once __DIR__ . '/inc/header.php';
require_once __DIR__ . '/inc/db.php';
require_once __DIR__ . '/inc/trending.php';

$pdo = getPDO();
$me = current_user();
$category = trim($_GET['category'] ?? '');
$items = get_trending_feedback($pdo, 10, $category);
$stats = get_trending_stats($items);
$categories = ['Course', 'Infrastructure', 'Cafeterias'];
?>

<div class="min-h-[calc(100vh-20rem)] py-12">
  <div class="max-w-5xl mx-auto">
    <div class="mb-8">
      <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4">
        <div>
          <p class="text-sm font-semibold uppercase tracking-wider text-purple-600 dark:text-purple-300 mb-2">
            Ranking Component
          </p>
          <h1 class="text-5xl font-bold gradient-text mb-4 animate-float">Trending Feedback</h1>
          <p class="text-xl text-gray-600 dark:text-gray-400">
            Top feedback ranked by community upvotes and downvotes.
          </p>
        </div>
        <a href="<?= $base_url ?>/feed.php" class="inline-flex items-center justify-center px-5 py-3 rounded-xl glass hover:bg-white/50 dark:hover:bg-white/10 text-gray-700 dark:text-gray-200 font-semibold transition-all">
          Back to Pulse Feed
        </a>
      </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
      <div class="glass rounded-2xl p-5">
        <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Ranked Items</p>
        <p class="text-3xl font-bold text-gray-800 dark:text-white"><?= $stats['count'] ?></p>
      </div>
      <div class="glass rounded-2xl p-5">
        <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Votes Analyzed</p>
        <p class="text-3xl font-bold text-gray-800 dark:text-white"><?= $stats['total_votes'] ?></p>
      </div>
      <div class="glass rounded-2xl p-5">
        <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Top Trend Score</p>
        <p class="text-3xl font-bold text-gray-800 dark:text-white"><?= $stats['top_score'] ?></p>
      </div>
    </div>

    <form method="get" class="glass rounded-2xl p-5 mb-8">
      <div class="flex flex-col sm:flex-row gap-4">
        <select name="category" class="flex-1 px-4 py-3 rounded-xl glass border-2 border-transparent focus:border-tech-blue dark:focus:border-tech-pink transition-all outline-none text-gray-700 dark:text-gray-200">
          <option value="">All Categories</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= htmlspecialchars($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>>
              <?= htmlspecialchars($cat) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="px-8 py-3 rounded-xl bg-gradient-to-r from-tech-blue via-tech-purple to-tech-pink text-white font-semibold hover:shadow-lg hover:scale-105 transition-all">
          Apply Filter
        </button>
      </div>
    </form>

    <?php if (empty($items)): ?>
      <div class="glass rounded-2xl p-12 text-center">
        <h3 class="text-2xl font-bold text-gray-700 dark:text-gray-300 mb-2">No Trending Feedback Yet</h3>
        <p class="text-gray-600 dark:text-gray-400 mb-6">
          Trending feedback will appear once approved feedback receives votes.
        </p>
        <a href="<?= $base_url ?>/submit.php" class="inline-block px-8 py-3 rounded-xl bg-gradient-to-r from-tech-blue via-tech-purple to-tech-pink text-white font-semibold hover:shadow-lg hover:scale-105 transition-all">
          Submit Feedback
        </a>
      </div>
    <?php else: ?>
      <div class="space-y-6">
        <?php foreach ($items as $it): ?>
          <?php
            $current_vote = 0;
            if ($me) {
                $stmt = $pdo->prepare('SELECT vote FROM votes WHERE feedback_id = ? AND user_id = ?');
                $stmt->execute([$it['id'], $me['id']]);
                $voteRow = $stmt->fetch(PDO::FETCH_ASSOC);
                $current_vote = $voteRow ? intval($voteRow['vote']) : 0;
            }

            if ($it['anonymous']) {
                $author_profile_pic = base_url('assets/anonymous.png');
                $author_name = 'Anonymous';
            } elseif (!empty($it['profile_picture'])) {
                $author_profile_pic = base_url('storage/profile_pics/' . $it['profile_picture']);
                $author_name = $it['username'] ?: 'Unknown';
            } else {
                $author_profile_pic = base_url('assets/default-avatar.png');
                $author_name = $it['username'] ?: 'Unknown';
            }
          ?>

          <article class="glass rounded-2xl p-6 hover:shadow-2xl transition-all duration-300">
            <div class="flex flex-col md:flex-row gap-5">
              <div class="flex md:flex-col items-center md:w-24 gap-3">
                <div class="w-16 h-16 rounded-2xl bg-gradient-to-r from-tech-blue via-tech-purple to-tech-pink text-white flex items-center justify-center shadow-lg">
                  <span class="text-2xl font-bold">#<?= intval($it['rank_position']) ?></span>
                </div>
                <div class="text-center">
                  <p class="text-xs text-gray-500 dark:text-gray-400">Score</p>
                  <p class="text-2xl font-bold text-gray-800 dark:text-white score-count" data-feedback-id="<?= $it['id'] ?>">
                    <?= intval($it['trend_score']) ?>
                  </p>
                </div>
              </div>

              <div class="flex-1">
                <div class="flex items-start gap-3 mb-3">
                  <img src="<?= htmlspecialchars($author_profile_pic) ?>"
                       alt="<?= htmlspecialchars($author_name) ?>"
                       class="w-11 h-11 rounded-full border-2 border-white/30 object-cover"
                       onerror="this.src='<?= $base_url ?>/assets/default-avatar.png'">
                  <div class="flex-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2 mb-1">
                      <span class="px-3 py-1 rounded-full bg-purple-100 dark:bg-purple-900/30 text-purple-700 dark:text-purple-300 text-xs font-bold">
                        <?= htmlspecialchars($it['category']) ?>
                      </span>
                      <span class="text-xs text-gray-500 dark:text-gray-400">
                        <?= date('M d, Y', strtotime($it['created_at'])) ?>
                      </span>
                    </div>
                    <h2 class="text-2xl font-bold text-gray-800 dark:text-white">
                      <?= htmlspecialchars($it['title']) ?>
                    </h2>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                      Submitted by <?= htmlspecialchars($author_name) ?>
                    </p>
                  </div>
                </div>

                <p class="text-gray-700 dark:text-gray-300 leading-relaxed mb-5">
                  <?= nl2br(htmlspecialchars(strlen($it['description']) > 260 ? substr($it['description'], 0, 260) . '...' : $it['description'])) ?>
                </p>

                <div class="flex flex-wrap items-center gap-3">
                  <button class="vote-btn flex items-center space-x-1.5 px-3 py-1.5 rounded-lg text-sm transition-all <?= ($current_vote === 1) ? 'bg-gradient-to-r from-green-500 to-emerald-500 text-white shadow-lg scale-105' : 'glass hover:bg-white/50 dark:hover:bg-white/10 text-gray-700 dark:text-gray-200' ?>"
                          data-feedback-id="<?= $it['id'] ?>"
                          data-vote="1">
                    <span>Like</span>
                    <span class="font-semibold like-count" data-feedback-id="<?= $it['id'] ?>"><?= intval($it['upvotes']) ?></span>
                  </button>

                  <button class="vote-btn flex items-center space-x-1.5 px-3 py-1.5 rounded-lg text-sm transition-all <?= ($current_vote === -1) ? 'bg-gradient-to-r from-red-500 to-rose-500 text-white shadow-lg scale-105' : 'glass hover:bg-white/50 dark:hover:bg-white/10 text-gray-700 dark:text-gray-200' ?>"
                          data-feedback-id="<?= $it['id'] ?>"
                          data-vote="-1">
                    <span>Dislike</span>
                    <span class="font-semibold dislike-count" data-feedback-id="<?= $it['id'] ?>"><?= intval($it['downvotes']) ?></span>
                  </button>

                  <a href="<?= $base_url ?>/feedback.php?id=<?= $it['id'] ?>" class="px-4 py-2 rounded-lg glass hover:bg-white/50 dark:hover:bg-white/10 text-gray-700 dark:text-gray-200 font-semibold transition-all">
                    View Details
                  </a>
                </div>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<script>
document.querySelectorAll('.vote-btn').forEach(btn => {
  btn.addEventListener('click', async function(e) {
    e.preventDefault();
    const feedbackId = this.dataset.feedbackId;
    const vote = parseInt(this.dataset.vote, 10);

    try {
      const response = await fetch('vote.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: 'feedback_id=' + encodeURIComponent(feedbackId) + '&vote=' + encodeURIComponent(vote)
      });

      const data = await response.json();
      if (!data.success) {
        alert(data.message || 'Please log in to vote.');
        return;
      }

      const likeCount = document.querySelector('.like-count[data-feedback-id="' + feedbackId + '"]');
      const dislikeCount = document.querySelector('.dislike-count[data-feedback-id="' + feedbackId + '"]');
      const scoreCount = document.querySelector('.score-count[data-feedback-id="' + feedbackId + '"]');
      const likeBtns = document.querySelectorAll('.vote-btn[data-feedback-id="' + feedbackId + '"][data-vote="1"]');
      const dislikeBtns = document.querySelectorAll('.vote-btn[data-feedback-id="' + feedbackId + '"][data-vote="-1"]');

      if (likeCount) likeCount.textContent = data.likes;
      if (dislikeCount) dislikeCount.textContent = data.dislikes;
      if (scoreCount) scoreCount.textContent = parseInt(data.likes, 10) - parseInt(data.dislikes, 10);

      likeBtns.forEach(likeBtn => {
        likeBtn.className = data.current_vote === 1
          ? 'vote-btn flex items-center space-x-1.5 px-3 py-1.5 rounded-lg text-sm transition-all bg-gradient-to-r from-green-500 to-emerald-500 text-white shadow-lg scale-105'
          : 'vote-btn flex items-center space-x-1.5 px-3 py-1.5 rounded-lg text-sm transition-all glass hover:bg-white/50 dark:hover:bg-white/10 text-gray-700 dark:text-gray-200';
      });

      dislikeBtns.forEach(dislikeBtn => {
        dislikeBtn.className = data.current_vote === -1
          ? 'vote-btn flex items-center space-x-1.5 px-3 py-1.5 rounded-lg text-sm transition-all bg-gradient-to-r from-red-500 to-rose-500 text-white shadow-lg scale-105'
          : 'vote-btn flex items-center space-x-1.5 px-3 py-1.5 rounded-lg text-sm transition-all glass hover:bg-white/50 dark:hover:bg-white/10 text-gray-700 dark:text-gray-200';
      });
    } catch (err) {
      console.error('Vote error:', err);
      alert('An error occurred. Please try again.');
    }
  });
});
</script>

<?php require_once __DIR__ . '/inc/footer.php'; ?>
