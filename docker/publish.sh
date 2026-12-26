#!/usr/bin/env bash
set -euo pipefail
[[ "$GITHUB_EVENT_NAME" == push && "$GITHUB_REF" == refs/heads/main ]]
registry="ghcr.io/${GITHUB_REPOSITORY,,}"
release=$(mktemp -d)
gh auth setup-git
git init -q -b portainer "$release"
cd "$release"
git remote add origin "https://github.com/$GITHUB_REPOSITORY.git"
git fetch --quiet --depth=1 origin main
if [[ "$(git rev-parse FETCH_HEAD)" != "$GITHUB_SHA" ]]; then
  echo "Skipped superseded revision $GITHUB_SHA"
  exit 0
fi
if [[ -n "$(git ls-remote --heads origin refs/heads/portainer)" ]]; then
  git fetch --quiet --depth=1 origin portainer
  git merge --ff-only FETCH_HEAD
  grep -q '^# FinWise release ' compose.portainer.yaml
fi

echo "$GH_TOKEN" | docker login ghcr.io -u "$GITHUB_ACTOR" --password-stdin
publish() {
  local repo="$registry-$1" tag="$registry-$1:$GITHUB_SHA" digest
  docker tag "$2" "$tag" || return 1
  digest=$(docker push "$tag" | awk '/digest: sha256:/ {print $3}') || return 1
  [[ "$digest" =~ ^sha256:[0-9a-f]{64}$ ]] || return 1
  printf '%s@%s' "$repo" "$digest"
}
app=$(publish app "$APP_IMAGE")
web=$(publish web "$WEB_IMAGE")
{
  echo "# FinWise release $GITHUB_SHA"
  sed -e "s|^  image: .*APP_IMAGE.*|  image: $app|" \
      -e "s|^    image: .*WEB_IMAGE.*|    image: $web|" \
      "$GITHUB_WORKSPACE/compose.portainer.yaml"
} > compose.portainer.yaml
grep -Fq "image: $app" compose.portainer.yaml
grep -Fq "image: $web" compose.portainer.yaml
APP_URL=https://finwise.test APP_KEY=placeholder DB_PASSWORD=placeholder POSTGRES_PASSWORD=placeholder \
  docker compose -f compose.portainer.yaml config -q
git add compose.portainer.yaml
if git diff --cached --quiet; then
  echo "This release is already on the portainer branch."
  exit 0
fi
git -c user.name=github-actions[bot] -c user.email=41898282+github-actions[bot]@users.noreply.github.com \
  commit -m "Release FinWise $GITHUB_SHA"
git push origin HEAD:refs/heads/portainer
printf 'FinWise %s ready for manual deployment\n\n- %s\n- %s\n' "$GITHUB_SHA" "$app" "$web" >> "$GITHUB_STEP_SUMMARY"
